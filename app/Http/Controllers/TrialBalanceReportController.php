<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\JournalEntryLine;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TrialBalanceReportController extends Controller
{
    /**
     * Display the Trial Balance.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'as_at' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $asAt = $validated['as_at'] ?? now()->toDateString();
        $search = trim($validated['search'] ?? '');

        $accounts = $this->getAccountsQuery($search)->get();

        $balances = $this->getAccountBalances(
            $accounts->pluck('id'),
            $asAt
        );

        $rows = $this->buildRows($accounts, $balances);

        $totals = $this->calculateTotals($rows);

        return view('reports.trial-balance.index', [
            'rows' => $rows,
            'asAt' => $asAt,
            'search' => $search,
            'totalDebits' => $totals['debits'],
            'totalCredits' => $totals['credits'],
            'difference' => $totals['difference'],
            'isBalanced' => $totals['is_balanced'],
        ]);
    }

    /**
     * Display a print-friendly Trial Balance.
     */
    public function print(Request $request)
    {
        $validated = $request->validate([
            'as_at' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $asAt = $validated['as_at'] ?? now()->toDateString();
        $search = trim($validated['search'] ?? '');

        $accounts = $this->getAccountsQuery($search)->get();

        $balances = $this->getAccountBalances(
            $accounts->pluck('id'),
            $asAt
        );

        $rows = $this->buildRows($accounts, $balances);

        $totals = $this->calculateTotals($rows);

        return view('reports.trial-balance.print', [
            'rows' => $rows,
            'asAt' => $asAt,
            'totalDebits' => $totals['debits'],
            'totalCredits' => $totals['credits'],
            'difference' => $totals['difference'],
            'isBalanced' => $totals['is_balanced'],
        ]);
    }

    /**
     * Export Trial Balance to CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'as_at' => ['nullable', 'date'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $asAt = $validated['as_at'] ?? now()->toDateString();
        $search = trim($validated['search'] ?? '');

        $accounts = $this->getAccountsQuery($search)->get();

        $balances = $this->getAccountBalances(
            $accounts->pluck('id'),
            $asAt
        );

        $rows = $this->buildRows($accounts, $balances);

        $totals = $this->calculateTotals($rows);

        $filename = 'trial-balance-' . $asAt . '.csv';

        return response()->streamDownload(function () use (
            $rows,
            $asAt,
            $totals
        ) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['DIETERAI PHARMACY']);
            fputcsv($handle, ['TRIAL BALANCE']);
            fputcsv($handle, ['As at', $asAt]);
            fputcsv($handle, []);

            fputcsv($handle, [
                'Account Code',
                'Account Name',
                'Total Debits',
                'Total Credits',
                'Debit Balance',
                'Credit Balance',
            ]);

            foreach ($rows as $row) {
                fputcsv($handle, [
                    $row->account->code,
                    $row->account->name,
                    number_format($row->total_debit, 2, '.', ''),
                    number_format($row->total_credit, 2, '.', ''),
                    number_format($row->debit_balance, 2, '.', ''),
                    number_format($row->credit_balance, 2, '.', ''),
                ]);
            }

            fputcsv($handle, []);

            fputcsv($handle, [
                'TOTAL',
                '',
                '',
                '',
                number_format($totals['debits'], 2, '.', ''),
                number_format($totals['credits'], 2, '.', ''),
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv',
        ]);
    }

    /**
     * Get active posting accounts.
     *
     * Parent accounts are excluded using the existing children
     * relationship. No is_postable column is required.
     */
    private function getAccountsQuery(string $search = '')
    {
        $query = Account::query()
            ->where('is_active', true)
            ->whereDoesntHave('children')
            ->orderBy('code');

        if ($search !== '') {
            $query->where(function ($builder) use ($search) {
                $builder->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%");
            });
        }

        return $query;
    }

    /**
     * Calculate posted journal totals for the selected accounts.
     */
    private function getAccountBalances($accountIds, string $asAt)
    {
        if ($accountIds->isEmpty()) {
            return collect();
        }

        return JournalEntryLine::query()
            ->join(
                'journal_entries',
                'journal_entries.id',
                '=',
                'journal_entry_lines.journal_entry_id'
            )
            ->where('journal_entries.status', 'posted')
            ->whereDate('journal_entries.entry_date', '<=', $asAt)
            ->whereIn('journal_entry_lines.account_id', $accountIds)
            ->select([
                'journal_entry_lines.account_id',
                DB::raw('SUM(journal_entry_lines.debit) as total_debit'),
                DB::raw('SUM(journal_entry_lines.credit) as total_credit'),
            ])
            ->groupBy('journal_entry_lines.account_id')
            ->get()
            ->keyBy('account_id');
    }

    /**
     * Build debit and credit balances for each account.
     */
    private function buildRows($accounts, $balances)
    {
        return $accounts->map(function ($account) use ($balances) {
            $balance = $balances->get($account->id);

            $totalDebit = (float) ($balance->total_debit ?? 0);
            $totalCredit = (float) ($balance->total_credit ?? 0);

            $netBalance = round(
                $totalDebit - $totalCredit,
                4
            );

            return (object) [
                'account' => $account,
                'total_debit' => $totalDebit,
                'total_credit' => $totalCredit,
                'debit_balance' => max(0, $netBalance),
                'credit_balance' => max(0, -$netBalance),
            ];
        });
    }

    /**
     * Calculate Trial Balance totals.
     */
    private function calculateTotals($rows): array
    {
        $totalDebits = round(
            $rows->sum('debit_balance'),
            2
        );

        $totalCredits = round(
            $rows->sum('credit_balance'),
            2
        );

        $difference = round(
            $totalDebits - $totalCredits,
            2
        );

        return [
            'debits' => $totalDebits,
            'credits' => $totalCredits,
            'difference' => $difference,
            'is_balanced' => abs($difference) < 0.01,
        ];
    }
}
