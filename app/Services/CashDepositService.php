<?php

namespace App\Services;

use App\Models\Account;
use App\Models\CashDeposit;
use App\Services\AccountingService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CashDepositService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {
    }

    /**
     * Record a new cash deposit.
     *
     * New deposits are always saved as drafts.
     */
    public function create(array $data): CashDeposit
    {
        return DB::transaction(function () use ($data) {

            $amount = round((float) ($data['amount'] ?? 0), 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The deposit amount must be greater than zero.',
                ]);
            }

            $destination = Account::whereKey(
                $data['destination_account_id'] ?? null
            )->where('is_active', true)->first();

            if (!$destination) {
                throw ValidationException::withMessages([
                    'destination_account_id' => 'Select an active destination account.',
                ]);
            }

            $sourceType = $data['source_type'] ?? 'unspecified';

            if (!in_array($sourceType, [
                'cash_on_hand',
                'other_receipts',
                'unspecified',
            ], true)) {
                throw ValidationException::withMessages([
                    'source_type' => 'The selected deposit source is invalid.',
                ]);
            }

            $sourceAccount = null;

            if (!empty($data['source_account_id'])) {
                $sourceAccount = Account::whereKey(
                    $data['source_account_id']
                )->where('is_active', true)->first();

                if (!$sourceAccount) {
                    throw ValidationException::withMessages([
                        'source_account_id' => 'Select an active source account.',
                    ]);
                }
            }

            if ($sourceType === 'unspecified' && $sourceAccount) {
                throw ValidationException::withMessages([
                    'source_type' => 'Choose a known source type when selecting a source account.',
                ]);
            }

            if ($sourceType !== 'unspecified' && !$sourceAccount) {
                throw ValidationException::withMessages([
                    'source_account_id' => 'Select the source account for this deposit.',
                ]);
            }

            if ($sourceAccount && $sourceAccount->id === $destination->id) {
                throw ValidationException::withMessages([
                    'destination_account_id' => 'The source and destination accounts cannot be the same.',
                ]);
            }

            return CashDeposit::create([
                'deposit_number' => 'DEP-' .
                    now()->format('Ymd') . '-' .
                    strtoupper(substr((string) Str::ulid(), -8)),

                'deposit_date' => $data['deposit_date'] ?? now()->toDateString(),
                'destination_account_id' => $destination->id,
                'source_account_id' => $sourceAccount?->id,
                'amount' => $amount,
                'reference_number' => $data['reference_number'] ?? null,
                'source_type' => $sourceType,
                'status' => 'draft',
                'description' => $data['description'] ?? null,
                'attachment_path' => $data['attachment_path'] ?? null,
                'recorded_by' => Auth::id(),
            ]);
        });
    }

    /**
     * Confirm a deposit.
     *
     * If the source account is known, create and post
     * the corresponding transfer journal.
     *
     * If the source is unspecified, confirm the deposit
     * for tracking without inventing an accounting entry.
     */
    public function confirm(int|CashDeposit $deposit): CashDeposit
    {
        return DB::transaction(function () use ($deposit) {

            $record = CashDeposit::whereKey(
                $deposit instanceof CashDeposit
                    ? $deposit->id
                    : $deposit
            )->lockForUpdate()->firstOrFail();

            if ($record->status !== 'draft') {
                throw ValidationException::withMessages([
                    'deposit' => 'Only draft deposits can be confirmed.',
                ]);
            }

            if ($record->journal_entry_id) {
                throw ValidationException::withMessages([
                    'deposit' => 'This deposit already has an associated journal entry.',
                ]);
            }

            if ($record->source_account_id) {

                $existingJournal = $this->accountingService->findSourceJournal(
                    'cash_deposit',
                    $record->id,
                    'deposit'
                );

                if ($existingJournal) {
                    throw ValidationException::withMessages([
                        'deposit' => 'An accounting journal already exists for this deposit.',
                    ]);
                }

                $journal = $this->accountingService->record([
                    'entry_date' => $record->deposit_date->toDateString(),
                    'description' => 'Cash deposit ' . $record->deposit_number,
                    'source_type' => 'cash_deposit',
                    'source_id' => $record->id,
                    'event_key' => 'deposit',
                    'metadata' => [
                        'deposit_number' => $record->deposit_number,
                        'reference_number' => $record->reference_number,
                    ],
                    'lines' => [
                        [
                            'account_id' => $record->destination_account_id,
                            'description' => 'Cash deposited into destination account',
                            'debit' => $record->amount,
                            'credit' => 0,
                        ],
                        [
                            'account_id' => $record->source_account_id,
                            'description' => 'Cash transferred from source account',
                            'debit' => 0,
                            'credit' => $record->amount,
                        ],
                    ],
                ]);

                $record->journal_entry_id = $journal->id;
            }

            $record->status = 'confirmed';
            $record->confirmed_by = Auth::id();
            $record->confirmed_at = now();
            $record->save();

            return $record->fresh([
                'destinationAccount',
                'sourceAccount',
                'journalEntry',
                'recordedBy',
                'confirmedBy',
            ]);
        });
    }

    /**
     * Cancel a draft or confirmed deposit.
     *
     * If the deposit has a posted journal, reverse it.
     * Never delete the original journal or deposit record.
     */
    public function cancel(
        int|CashDeposit $deposit,
        string $reason
    ): CashDeposit {

        return DB::transaction(function () use ($deposit, $reason) {

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'cancellation_reason' => 'Provide a reason for cancelling this deposit.',
                ]);
            }

            $record = CashDeposit::whereKey(
                $deposit instanceof CashDeposit
                    ? $deposit->id
                    : $deposit
            )->lockForUpdate()->firstOrFail();

            if ($record->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'deposit' => 'This deposit has already been cancelled.',
                ]);
            }

            if (!in_array($record->status, ['draft', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'deposit' => 'This deposit cannot be cancelled.',
                ]);
            }

            if ($record->journal_entry_id) {
                $this->accountingService->reverseJournal(
                    $record->journal_entry_id,
                    'Cancellation of cash deposit ' .
                    $record->deposit_number . ': ' . $reason
                );
            }

            $record->update([
                'status' => 'cancelled',
                'cancelled_by' => Auth::id(),
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ]);

            return $record->fresh([
                'destinationAccount',
                'sourceAccount',
                'journalEntry',
                'recordedBy',
                'confirmedBy',
                'cancelledBy',
            ]);
        });
    }
}
