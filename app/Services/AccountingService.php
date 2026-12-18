<?php

namespace App\Services;

use App\Models\Account;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use App\Services\Accounting\FinancialPeriodService;

class AccountingService
{
    public function __construct(
        protected FinancialPeriodService $financialPeriodService
    ) {
    }

    /**
     * Create a draft journal entry.
     *
     * Each line must contain:
     * account_id, debit, credit, description (optional).
     */
    public function createJournal(array $data): JournalEntry
    {
        return DB::transaction(function () use ($data) {

            if (empty($data['lines']) || count($data['lines']) < 2) {
                throw ValidationException::withMessages([
                    'lines' => 'A journal must contain at least two lines.',
                ]);
            }

            $journal = JournalEntry::create([
                'entry_date' => $data['entry_date'] ?? now()->toDateString(),
                'description' => $data['description'],
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'event_key' => $data['event_key'] ?? null,
                'status' => 'draft',
                'created_by' => Auth::id(),
                'metadata' => $data['metadata'] ?? null,
            ]);

            foreach ($data['lines'] as $line) {
                $this->addLine($journal, $line);
            }

            return $journal->load('lines.account');
        });
    }

    /**
     * Add a journal line.
     */
    public function addLine(
        JournalEntry $journal,
        array $line
    ): JournalEntryLine {

        if ($journal->status !== 'draft') {
            throw new InvalidArgumentException(
                'You cannot modify a posted journal.'
            );
        }

        $account = Account::whereKey($line['account_id'])
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'account_id' => 'The selected account is unavailable or inactive.',
            ]);
        }

        $debit = round((float) ($line['debit'] ?? 0), 2);
        $credit = round((float) ($line['credit'] ?? 0), 2);

        if ($debit < 0 || $credit < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Debit and credit amounts cannot be negative.',
            ]);
        }

        if (
            ($debit > 0 && $credit > 0) ||
            ($debit == 0 && $credit == 0)
        ) {
            throw ValidationException::withMessages([
                'amount' => 'A journal line must contain either a debit or credit amount.',
            ]);
        }

        return $journal->lines()->create([
            'account_id' => $account->id,
            'description' => $line['description'] ?? null,
            'debit' => $debit,
            'credit' => $credit,
        ]);
    }

    /**
     * Post a journal entry.
     *
     * Posting is only allowed when the journal date belongs
     * to an open accounting period in an open financial year.
     */
    public function postJournal(
        int|JournalEntry $journal
    ): JournalEntry {

        return DB::transaction(function () use ($journal) {

            $entry = JournalEntry::whereKey(
                $journal instanceof JournalEntry
                    ? $journal->id
                    : $journal
            )->lockForUpdate()->firstOrFail();

            if ($entry->status !== 'draft') {
                throw ValidationException::withMessages([
                    'journal' => 'Only draft journals can be posted.',
                ]);
            }

            /*
             * FINANCIAL PERIOD VALIDATION
             *
             * This prevents posting into:
             * - A date without an accounting period.
             * - A closed accounting period.
             * - A locked accounting period.
             * - A closed financial year.
             *
             * Draft journals may still be created, but cannot
             * be posted unless their entry date is open.
             */
            $this->financialPeriodService->ensureDateIsOpen(
                $entry->entry_date
            );

            $lines = $entry->lines()
                ->lockForUpdate()
                ->get();

            if ($lines->count() < 2) {
                throw ValidationException::withMessages([
                    'journal' => 'A journal requires at least two lines.',
                ]);
            }

            $debit = round(
                (float) $lines->sum('debit'),
                2
            );

            $credit = round(
                (float) $lines->sum('credit'),
                2
            );

            if ($debit <= 0 || abs($debit - $credit) >= 0.01) {
                throw ValidationException::withMessages([
                    'journal' => 'Journal entry is not balanced. Total debits must equal total credits.',
                ]);
            }

            // Revalidate that accounts remain active.
            $accountIds = $lines->pluck('account_id')->unique();

            $activeCount = Account::whereIn('id', $accountIds)
                ->where('is_active', true)
                ->count();

            if ($activeCount !== $accountIds->count()) {
                throw ValidationException::withMessages([
                    'journal' => 'One or more journal accounts are inactive.',
                ]);
            }

            $entry->update([
                'status' => 'posted',
                'posted_by' => Auth::id(),
                'posted_at' => now(),
            ]);

            return $entry->fresh('lines.account');
        });
    }

    /**
     * Create and immediately post a journal.
     */
    public function record(array $data): JournalEntry
    {
        return DB::transaction(function () use ($data) {

            $journal = $this->createJournal($data);

            return $this->postJournal($journal);
        });
    }

    /**
     * Reverse an already posted journal.
     *
     * Original entries are never deleted or edited.
     * The reversal must also pass financial-period validation.
     */
    public function reverseJournal(
        int|JournalEntry $journal,
        string $reason
    ): JournalEntry {

        return DB::transaction(function () use ($journal, $reason) {

            $original = JournalEntry::whereKey(
                $journal instanceof JournalEntry
                    ? $journal->id
                    : $journal
            )->lockForUpdate()->firstOrFail();

            if ($original->status !== 'posted') {
                throw ValidationException::withMessages([
                    'journal' => 'Only posted journals can be reversed.',
                ]);
            }

            if ($original->reversals()->exists()) {
                throw ValidationException::withMessages([
                    'journal' => 'This journal has already been reversed.',
                ]);
            }

            $original->load('lines');

            $reversal = JournalEntry::create([
                'entry_date' => now()->toDateString(),
                'description' => 'Reversal of ' .
                    $original->entry_number . ': ' . $reason,
                'source_type' => 'journal_reversal',
                'source_id' => $original->id,
                'event_key' => 'reversal',
                'status' => 'draft',
                'created_by' => Auth::id(),
                'reversal_of_id' => $original->id,
                'metadata' => [
                    'reason' => $reason,
                    'original_entry' => $original->entry_number,
                ],
            ]);

            foreach ($original->lines as $line) {
                $this->addLine($reversal, [
                    'account_id' => $line->account_id,
                    'description' => 'Reversal: ' . $line->description,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                ]);
            }

            $postedReversal = $this->postJournal($reversal);

            $original->update([
                'reversed_at' => now(),
            ]);

            return $postedReversal;
        });
    }

    /**
     * Find an existing source journal.
     */
    public function findSourceJournal(
        string $sourceType,
        int $sourceId,
        string $eventKey
    ): ?JournalEntry {

        return JournalEntry::where('source_type', $sourceType)
            ->where('source_id', $sourceId)
            ->where('event_key', $eventKey)
            ->first();
    }

    /**
     * Return the account balance.
     */
    public function accountBalance(
        int|Account $account,
        ?string $from = null,
        ?string $to = null
    ): float {

        $accountId = $account instanceof Account
            ? $account->id
            : $account;

        $query = JournalEntryLine::where('account_id', $accountId)
            ->whereHas('journalEntry', function ($query) use ($from, $to) {
                $query->where('status', 'posted');

                if ($from) {
                    $query->whereDate('entry_date', '>=', $from);
                }

                if ($to) {
                    $query->whereDate('entry_date', '<=', $to);
                }
            });

        $totals = $query
            ->selectRaw('COALESCE(SUM(debit), 0) as debit_total')
            ->selectRaw('COALESCE(SUM(credit), 0) as credit_total')
            ->first();

        $accountModel = Account::findOrFail($accountId);

        $debit = (float) $totals->debit_total;
        $credit = (float) $totals->credit_total;

        return round(
            $accountModel->normal_balance === 'debit'
                ? $debit - $credit
                : $credit - $debit,
            2
        );
    }
}
