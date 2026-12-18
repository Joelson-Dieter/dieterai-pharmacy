<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\Builder;

class GeneralLedgerController extends Controller
{
    /**
     * Display all posted financial transactions.
     */
    public function index(Request $request)
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'account_id' => ['nullable', 'integer', 'exists:accounts,id'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $query = JournalEntryLine::query()
            ->with([
                'account',
                'journalEntry.creator',
                'journalEntry.poster',
            ])
            ->whereHas('journalEntry', function ($journal) {
                $journal->where('status', 'posted');
            });

        // Filter by account.
        if (!empty($filters['account_id'])) {
            $query->where('account_id', $filters['account_id']);
        }

        // Filter by date range.
        $this->applyDateFilters($query, $filters);

        // Search transaction details.
        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('journal_entry_lines.description', 'like', "%{$search}%")
                    ->orWhereHas('account', function ($account) use ($search) {
                        $account->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('journalEntry', function ($journal) use ($search) {
                        $journal->where('entry_number', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('source_type', 'like', "%{$search}%");
                    });
            });
        }

        // Calculate totals using the selected filters.
        $summaryQuery = clone $query;

        $summary = [
            'total_debit' => (float) $summaryQuery->sum('journal_entry_lines.debit'),
            'total_credit' => (float) $summaryQuery->sum('journal_entry_lines.credit'),
            'transactions' => (int) (clone $summaryQuery)->count('journal_entry_lines.id'),
        ];

        $summary['difference'] = round(
            $summary['total_debit'] - $summary['total_credit'],
            2
        );

        // Latest transactions first.
        $transactions = $query
            ->join(
                'journal_entries',
                'journal_entry_lines.journal_entry_id',
                '=',
                'journal_entries.id'
            )
            ->select('journal_entry_lines.*')
            ->orderByDesc('journal_entries.entry_date')
            ->orderByDesc('journal_entry_lines.id')
            ->paginate(25)
            ->withQueryString();

        $accounts = Account::query()
            ->orderBy('code')
            ->get();

        return view('accounting.ledger.index', compact(
            'transactions',
            'accounts',
            'summary',
            'filters'
        ));
    }

    /**
     * Display the ledger for an individual account.
     */
    public function account(Request $request, Account $account)
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'search' => ['nullable', 'string', 'max:150'],
        ]);

        // Base account ledger query.
        $query = JournalEntryLine::query()
            ->with([
                'journalEntry.creator',
                'journalEntry.poster',
            ])
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', function ($journal) {
                $journal->where('status', 'posted');
            });

        // Apply date filters.
        $this->applyDateFilters($query, $filters);

        // Apply search only to displayed transactions.
        if (!empty($filters['search'])) {
            $search = $filters['search'];

            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('journalEntry', function ($journal) use ($search) {
                        $journal->where('entry_number', 'like', "%{$search}%")
                            ->orWhere('description', 'like', "%{$search}%")
                            ->orWhere('source_type', 'like', "%{$search}%");
                    });
            });
        }

        // Summary for the displayed filtered transactions.
        $summaryQuery = clone $query;

        $summary = [
            'total_debit' => (float) $summaryQuery->sum('debit'),
            'total_credit' => (float) $summaryQuery->sum('credit'),
            'transactions' => (int) (clone $summaryQuery)->count(),
        ];

        // Opening balance: all posted transactions before the selected start date.
        $openingBalance = 0.00;

        if (!empty($filters['from'])) {
            $openingBalance = $this->calculateAccountBalance(
                $account,
                $filters['from'],
                null,
                true
            );
        }

        // Calculate the true closing balance at the end of the selected period.
        // This deliberately ignores the search filter.
        $closingBalance = $this->calculateAccountBalance(
            $account,
            $filters['to'] ?? null,
            null,
            false
        );

        // Get account transactions in chronological order.
        $transactions = $query
            ->join(
                'journal_entries',
                'journal_entry_lines.journal_entry_id',
                '=',
                'journal_entries.id'
            )
            ->select('journal_entry_lines.*')
            ->orderBy('journal_entries.entry_date')
            ->orderBy('journal_entry_lines.id')
            ->paginate(25)
            ->withQueryString();

        // Calculate the actual running balance for each displayed transaction.
        // This includes preceding transactions that may be on previous pages
        // or excluded by the search filter.
        $transactions->getCollection()->transform(function ($line) use ($account) {

            $entryDate = $line->journalEntry->entry_date->toDateString();

            $balance = $this->calculateAccountBalance(
                $account,
                $entryDate,
                $line->id,
                false
            );

            $line->running_balance = round($balance, 2);

            return $line;
        });

        return view('accounting.ledger.account', compact(
            'account',
            'transactions',
            'openingBalance',
            'closingBalance',
            'summary',
            'filters'
        ));
    }

    /**
     * Apply date filters to a journal line query.
     */
    private function applyDateFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['from'])) {
            $query->whereHas('journalEntry', function ($journal) use ($filters) {
                $journal->whereDate('entry_date', '>=', $filters['from']);
            });
        }

        if (!empty($filters['to'])) {
            $query->whereHas('journalEntry', function ($journal) use ($filters) {
                $journal->whereDate('entry_date', '<=', $filters['to']);
            });
        }
    }

    /**
     * Calculate an account balance from posted journal lines.
     *
     * If $beforeDate is true, calculate strictly before the supplied date.
     *
     * If $lineId is supplied, calculate up to and including that line,
     * using entry date and line ID to maintain chronological order.
     */
    private function calculateAccountBalance(
        Account $account,
        ?string $date = null,
        ?int $lineId = null,
        bool $beforeDate = false
    ): float {

        $query = JournalEntryLine::query()
            ->where('account_id', $account->id)
            ->whereHas('journalEntry', function ($journal) use (
                $date,
                $lineId,
                $beforeDate
            ) {
                $journal->where('status', 'posted');

                if ($date !== null) {
                    if ($beforeDate) {
                        $journal->whereDate('entry_date', '<', $date);
                    } else {
                        $journal->whereDate('entry_date', '<=', $date);
                    }
                }
            });

        // When calculating the balance at a particular transaction,
        // exclude later lines on the same date.
        if ($date !== null && $lineId !== null && !$beforeDate) {
            $query->where(function ($q) use ($date, $lineId) {

                $q->whereHas('journalEntry', function ($journal) use ($date) {
                    $journal->whereDate('entry_date', '<', $date);
                })
                ->orWhere(function ($sameDate) use ($date, $lineId) {

                    $sameDate->where('id', '<=', $lineId)
                        ->whereHas('journalEntry', function ($journal) use ($date) {
                            $journal->whereDate('entry_date', '=', $date);
                        });

                });

            });
        }

        $debit = (float) $query->sum('debit');
        $credit = (float) $query->sum('credit');

        // Respect the account's normal balance.
        if ($account->normal_balance === 'debit') {
            return round($debit - $credit, 2);
        }

        return round($credit - $debit, 2);
    }
}
