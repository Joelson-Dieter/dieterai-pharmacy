<?php

namespace App\Services\Accounting;

use App\Models\AccountingPeriod;
use App\Models\FinancialPeriodAudit;
use App\Models\FinancialYear;
use App\Models\JournalEntry;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinancialPeriodService
{
    /**
     * Create a financial year and generate its 12 monthly periods.
     *
     * Financial years must start on the first day of a month
     * and end on the last day of a month.
     */
    public function createFinancialYear(
        array $data,
        ?int $userId = null
    ): FinancialYear {
        $startDate = Carbon::parse($data['start_date'])->startOfDay();
        $endDate = Carbon::parse($data['end_date'])->startOfDay();

        if ($startDate->greaterThanOrEqualTo($endDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'The financial year end date must be after its start date.',
            ]);
        }

        if (! $startDate->isStartOfMonth()) {
            throw ValidationException::withMessages([
                'start_date' => 'A financial year must start on the first day of a month.',
            ]);
        }

        if (! $endDate->isLastOfMonth()) {
            throw ValidationException::withMessages([
                'end_date' => 'A financial year must end on the last day of a month.',
            ]);
        }

        $expectedEndDate = $startDate->copy()
            ->addYearNoOverflow()
            ->subDay();

        if (! $endDate->isSameDay($expectedEndDate)) {
            throw ValidationException::withMessages([
                'end_date' => 'A financial year must cover exactly twelve consecutive calendar months.',
            ]);
        }

        return DB::transaction(function () use (
            $data,
            $startDate,
            $endDate,
            $userId
        ) {
            $this->ensureNoOverlappingFinancialYear(
                $startDate,
                $endDate
            );

            $makeCurrent = (bool) ($data['is_current'] ?? false);

            if ($makeCurrent) {
                FinancialYear::query()
                    ->lockForUpdate()
                    ->get();

                FinancialYear::query()
                    ->where('is_current', true)
                    ->update(['is_current' => false]);
            }

            $financialYear = FinancialYear::create([
                'name' => $data['name'],
                'code' => $data['code'],
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
                'status' => 'open',
                'is_current' => $makeCurrent,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->generateMonthlyPeriods($financialYear);

            $this->recordAudit(
                $financialYear,
                null,
                'financial_year_created',
                null,
                'open',
                $userId,
                'Financial year created.'
            );

            return $financialYear->load('periods');
        });
    }

    /**
     * Generate twelve monthly accounting periods.
     */
    public function generateMonthlyPeriods(
        FinancialYear $financialYear
    ): void {
        if ($financialYear->periods()->exists()) {
            throw ValidationException::withMessages([
                'financial_year' => 'Accounting periods have already been generated for this financial year.',
            ]);
        }

        $startDate = Carbon::parse($financialYear->start_date)->startOfDay();
        $endDate = Carbon::parse($financialYear->end_date)->startOfDay();

        if (! $startDate->isStartOfMonth() || ! $endDate->isLastOfMonth()) {
            throw ValidationException::withMessages([
                'financial_year' => 'The financial year must start on the first day and end on the last day of a calendar month.',
            ]);
        }

        $expectedEndDate = $startDate->copy()
            ->addYearNoOverflow()
            ->subDay();

        if (! $endDate->isSameDay($expectedEndDate)) {
            throw ValidationException::withMessages([
                'financial_year' => 'The financial year must cover exactly twelve calendar months.',
            ]);
        }

        for ($number = 1; $number <= 12; $number++) {
            $periodStart = $startDate->copy()
                ->addMonthsNoOverflow($number - 1);

            $periodEnd = $periodStart->copy()->endOfMonth();

            if ($periodEnd->greaterThan($endDate)) {
                $periodEnd = $endDate->copy();
            }

            AccountingPeriod::create([
                'financial_year_id' => $financialYear->id,
                'name' => $periodStart->format('F Y'),
                'period_number' => $number,
                'start_date' => $periodStart->toDateString(),
                'end_date' => $periodEnd->toDateString(),
                'status' => 'open',
            ]);
        }
    }

    /**
     * Set the current financial year.
     */
    public function setCurrentFinancialYear(
        int $financialYearId,
        ?int $userId = null
    ): FinancialYear {
        return DB::transaction(function () use (
            $financialYearId,
            $userId
        ) {
            FinancialYear::query()
                ->lockForUpdate()
                ->get();

            $financialYear = FinancialYear::query()
                ->findOrFail($financialYearId);

            if ($financialYear->status !== 'open') {
                throw ValidationException::withMessages([
                    'financial_year' => 'Only an open financial year can be set as current.',
                ]);
            }

            FinancialYear::query()
                ->where('is_current', true)
                ->where('id', '!=', $financialYear->id)
                ->update(['is_current' => false]);

            $financialYear->update([
                'is_current' => true,
            ]);

            $this->recordAudit(
                $financialYear,
                null,
                'financial_year_set_current',
                null,
                'current',
                $userId,
                'Financial year set as current.'
            );

            return $financialYear->fresh();
        });
    }

    /**
     * Close an accounting period.
     *
     * Draft and unbalanced posted journals prevent closure.
     */
    public function closePeriod(
        int $periodId,
        ?int $userId = null,
        ?string $notes = null
    ): AccountingPeriod {
        return DB::transaction(function () use (
            $periodId,
            $userId,
            $notes
        ) {
            $period = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($periodId);

            $financialYear = FinancialYear::query()
                ->lockForUpdate()
                ->findOrFail($period->financial_year_id);

            $this->ensureFinancialYearIsOpen($financialYear);

            if ($period->status !== 'open') {
                throw ValidationException::withMessages([
                    'period' => 'Only an open accounting period can be closed.',
                ]);
            }

            $this->ensurePeriodHasNoUnresolvedJournals($period);

            $period->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $userId ?? Auth::id(),
                'notes' => $notes ?? $period->notes,
            ]);

            $this->recordAudit(
                $financialYear,
                $period,
                'period_closed',
                'open',
                'closed',
                $userId,
                $notes
            );

            return $period->fresh([
                'financialYear',
                'closedBy',
            ]);
        });
    }

    /**
     * Check for draft or unbalanced posted journals in a period.
     */
    protected function ensurePeriodHasNoUnresolvedJournals(
        AccountingPeriod $period
    ): void {
        $draftExists = JournalEntry::query()
            ->whereDate('entry_date', '>=', $period->start_date->toDateString())
            ->whereDate('entry_date', '<=', $period->end_date->toDateString())
            ->where('status', 'draft')
            ->exists();

        if ($draftExists) {
            throw ValidationException::withMessages([
                'period' => 'This period cannot be closed because it contains draft journal entries. Post or resolve all draft journals first.',
            ]);
        }

        $postedEntries = JournalEntry::query()
            ->whereDate('entry_date', '>=', $period->start_date->toDateString())
            ->whereDate('entry_date', '<=', $period->end_date->toDateString())
            ->where('status', 'posted')
            ->with([
                'lines:id,journal_entry_id,debit,credit',
            ])
            ->lockForUpdate()
            ->get();

        $unresolvedEntries = [];

        foreach ($postedEntries as $entry) {
            $lines = $entry->lines;

            $totalDebit = round(
                (float) $lines->sum('debit'),
                2
            );

            $totalCredit = round(
                (float) $lines->sum('credit'),
                2
            );

            if (
                $lines->isEmpty()
                || $totalDebit <= 0
                || $totalCredit <= 0
                || $totalDebit !== $totalCredit
            ) {
                $unresolvedEntries[] = $entry->entry_number;
            }
        }

        if (! empty($unresolvedEntries)) {
            $entryNumbers = implode(
                ', ',
                array_slice($unresolvedEntries, 0, 5)
            );

            $remaining = count($unresolvedEntries) - 5;

            $message = 'This period cannot be closed because it contains unbalanced or incomplete posted journal entries: '
                . $entryNumbers;

            if ($remaining > 0) {
                $message .= ' and ' . $remaining . ' more.';
            } else {
                $message .= '.';
            }

            throw ValidationException::withMessages([
                'period' => $message,
            ]);
        }
    }

    /**
     * Reopen a previously closed accounting period.
     */
    public function reopenPeriod(
        int $periodId,
        ?int $userId = null,
        ?string $notes = null
    ): AccountingPeriod {
        return DB::transaction(function () use (
            $periodId,
            $userId,
            $notes
        ) {
            $period = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($periodId);

            $financialYear = FinancialYear::query()
                ->lockForUpdate()
                ->findOrFail($period->financial_year_id);

            $this->ensureFinancialYearIsOpen($financialYear);

            if ($period->status !== 'closed') {
                throw ValidationException::withMessages([
                    'period' => 'Only a closed accounting period can be reopened.',
                ]);
            }

            $period->update([
                'status' => 'open',
                'closed_at' => null,
                'closed_by' => null,
                'notes' => $notes ?? $period->notes,
            ]);

            $this->recordAudit(
                $financialYear,
                $period,
                'period_reopened',
                'closed',
                'open',
                $userId,
                $notes
            );

            return $period->fresh(['financialYear']);
        });
    }

    /**
     * Lock a closed accounting period.
     */
    public function lockPeriod(
        int $periodId,
        ?int $userId = null,
        ?string $notes = null
    ): AccountingPeriod {
        return DB::transaction(function () use (
            $periodId,
            $userId,
            $notes
        ) {
            $period = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($periodId);

            $financialYear = FinancialYear::query()
                ->lockForUpdate()
                ->findOrFail($period->financial_year_id);

            $this->ensureFinancialYearIsOpen($financialYear);

            if ($period->status !== 'closed') {
                throw ValidationException::withMessages([
                    'period' => 'An accounting period must be closed before it can be locked.',
                ]);
            }

            $period->update([
                'status' => 'locked',
                'locked_at' => now(),
                'locked_by' => $userId ?? Auth::id(),
                'notes' => $notes ?? $period->notes,
            ]);

            $this->recordAudit(
                $financialYear,
                $period,
                'period_locked',
                'closed',
                'locked',
                $userId,
                $notes
            );

            return $period->fresh([
                'financialYear',
                'lockedBy',
            ]);
        });
    }

    /**
     * Unlock a locked accounting period.
     *
     * Unlocking returns the period to closed status.
     */
    public function unlockPeriod(
        int $periodId,
        ?int $userId = null,
        ?string $notes = null
    ): AccountingPeriod {
        return DB::transaction(function () use (
            $periodId,
            $userId,
            $notes
        ) {
            $period = AccountingPeriod::query()
                ->lockForUpdate()
                ->findOrFail($periodId);

            $financialYear = FinancialYear::query()
                ->lockForUpdate()
                ->findOrFail($period->financial_year_id);

            $this->ensureFinancialYearIsOpen($financialYear);

            if ($period->status !== 'locked') {
                throw ValidationException::withMessages([
                    'period' => 'Only a locked accounting period can be unlocked.',
                ]);
            }

            $period->update([
                'status' => 'closed',
                'locked_at' => null,
                'locked_by' => null,
                'notes' => $notes ?? $period->notes,
            ]);

            $this->recordAudit(
                $financialYear,
                $period,
                'period_unlocked',
                'locked',
                'closed',
                $userId,
                $notes
            );

            return $period->fresh(['financialYear']);
        });
    }

    /**
     * Close a financial year.
     *
     * All twelve periods must be closed or locked.
     */
    public function closeFinancialYear(
        int $financialYearId,
        ?int $userId = null,
        ?string $notes = null
    ): FinancialYear {
        return DB::transaction(function () use (
            $financialYearId,
            $userId,
            $notes
        ) {
            $financialYear = FinancialYear::query()
                ->lockForUpdate()
                ->findOrFail($financialYearId);

            if ($financialYear->status !== 'open') {
                throw ValidationException::withMessages([
                    'financial_year' => 'This financial year is already closed.',
                ]);
            }

            $periods = $financialYear->periods()
                ->lockForUpdate()
                ->get();

            if ($periods->count() !== 12) {
                throw ValidationException::withMessages([
                    'financial_year' => 'The financial year must have all twelve accounting periods.',
                ]);
            }

            if ($periods->contains(fn ($period) => $period->status === 'open')) {
                throw ValidationException::withMessages([
                    'financial_year' => 'Close all open accounting periods before closing the financial year.',
                ]);
            }

            if ($periods->contains(fn ($period) => ! in_array($period->status, ['closed', 'locked'], true))) {
                throw ValidationException::withMessages([
                    'financial_year' => 'One or more accounting periods have an invalid status.',
                ]);
            }

            $financialYear->update([
                'status' => 'closed',
                'is_current' => false,
                'closed_at' => now(),
                'closed_by' => $userId ?? Auth::id(),
                'notes' => $notes ?? $financialYear->notes,
            ]);

            $this->recordAudit(
                $financialYear,
                null,
                'financial_year_closed',
                'open',
                'closed',
                $userId,
                $notes
            );

            return $financialYear->fresh(['periods']);
        });
    }

    /**
     * Reopen a closed financial year.
     *
     * Locked accounting periods remain locked.
     */
    public function reopenFinancialYear(
        int $financialYearId,
        ?int $userId = null,
        ?string $notes = null
    ): FinancialYear {
        return DB::transaction(function () use (
            $financialYearId,
            $userId,
            $notes
        ) {
            $financialYear = FinancialYear::query()
                ->lockForUpdate()
                ->findOrFail($financialYearId);

            if ($financialYear->status !== 'closed') {
                throw ValidationException::withMessages([
                    'financial_year' => 'Only a closed financial year can be reopened.',
                ]);
            }

            $financialYear->update([
                'status' => 'open',
                'is_current' => false,
                'closed_at' => null,
                'closed_by' => null,
                'notes' => $notes ?? $financialYear->notes,
            ]);

            $this->recordAudit(
                $financialYear,
                null,
                'financial_year_reopened',
                'closed',
                'open',
                $userId,
                $notes
            );

            return $financialYear->fresh(['periods']);
        });
    }

    /**
     * Find the accounting period containing a date.
     *
     * Returns only periods belonging to an open financial year
     * and having open status.
     */
    public function findPeriodForDate(
        Carbon|string $date
    ): ?AccountingPeriod {
        $date = Carbon::parse($date)->toDateString();

        return AccountingPeriod::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->where('status', 'open')
            ->whereHas('financialYear', function ($query) {
                $query->where('status', 'open');
            })
            ->with('financialYear')
            ->first();
    }

    /**
     * Ensure a date belongs to an open accounting period.
     *
     * Posting workflows must call this method before posting.
     */
    public function ensureDateIsOpen(
        Carbon|string $date
    ): AccountingPeriod {
        $date = Carbon::parse($date)->toDateString();

        $period = AccountingPeriod::query()
            ->whereDate('start_date', '<=', $date)
            ->whereDate('end_date', '>=', $date)
            ->with('financialYear')
            ->first();

        if (! $period) {
            throw ValidationException::withMessages([
                'entry_date' => 'No accounting period exists for the selected date.',
            ]);
        }

        if (! $period->financialYear || $period->financialYear->status !== 'open') {
            throw ValidationException::withMessages([
                'entry_date' => 'The financial year for this date is closed. Posting is not allowed.',
            ]);
        }

        if ($period->status !== 'open') {
            throw ValidationException::withMessages([
                'entry_date' => 'The accounting period for this date is '
                    . $period->status
                    . '. Posting is not allowed.',
            ]);
        }

        return $period;
    }

    /**
     * Check that financial years do not overlap.
     */
    protected function ensureNoOverlappingFinancialYear(
        Carbon $startDate,
        Carbon $endDate
    ): void {
        $overlapExists = FinancialYear::query()
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->exists();

        if ($overlapExists) {
            throw ValidationException::withMessages([
                'start_date' => 'This financial year overlaps with an existing financial year.',
            ]);
        }
    }

    /**
     * Ensure a financial year is open.
     */
    protected function ensureFinancialYearIsOpen(
        FinancialYear $financialYear
    ): void {
        if ($financialYear->status !== 'open') {
            throw ValidationException::withMessages([
                'financial_year' => 'This financial year is closed. Period changes are not allowed.',
            ]);
        }
    }

    /**
     * Record a financial period audit event.
     */
    protected function recordAudit(
        FinancialYear $financialYear,
        ?AccountingPeriod $period,
        string $action,
        ?string $previousStatus,
        ?string $newStatus,
        ?int $userId,
        ?string $notes = null
    ): void {
        FinancialPeriodAudit::create([
            'financial_year_id' => $financialYear->id,
            'accounting_period_id' => $period?->id,
            'action' => $action,
            'previous_status' => $previousStatus,
            'new_status' => $newStatus,
            'performed_by' => $userId ?? Auth::id(),
            'notes' => $notes,
        ]);
    }
}
