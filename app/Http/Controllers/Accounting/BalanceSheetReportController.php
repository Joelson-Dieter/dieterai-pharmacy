<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\BalanceSheetReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BalanceSheetReportController extends Controller
{
    public function __construct(
        protected BalanceSheetReportService $balanceSheetService
    ) {
    }

    /**
     * Display the Balance Sheet.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'as_at_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],
        ]);

        $asAtDate = $validated['as_at_date']
            ?? now()->toDateString();

        $report = $this->balanceSheetService->generate($asAtDate);

        return view('accounting.balance-sheet.index', [
            'report' => $report,
            'asAtDate' => $asAtDate,
        ]);
    }

    /**
     * Display the print-friendly Balance Sheet.
     */
    public function print(Request $request)
    {
        $validated = $request->validate([
            'as_at_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],
        ]);

        $asAtDate = $validated['as_at_date']
            ?? now()->toDateString();

        $report = $this->balanceSheetService->generate($asAtDate);

        return view('accounting.balance-sheet.print', [
            'report' => $report,
            'asAtDate' => $asAtDate,
        ]);
    }

    /**
     * Export the Balance Sheet to CSV.
     */
    public function csv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'as_at_date' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],
        ]);

        $asAtDate = $validated['as_at_date']
            ?? now()->toDateString();

        $report = $this->balanceSheetService->generate($asAtDate);

        $filename = 'balance-sheet-' . $asAtDate . '.csv';

        return response()->streamDownload(function () use ($report, $asAtDate) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['DIETERAI PHARMACY']);
            fputcsv($handle, ['BALANCE SHEET']);
            fputcsv($handle, ['As at', $asAtDate]);
            fputcsv($handle, []);

            // ASSETS
            fputcsv($handle, ['ASSETS']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount (KES)']);

            foreach ($report['asset_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    number_format($account['amount'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, [
                '',
                'TOTAL ASSETS',
                number_format($report['total_assets'], 2, '.', ''),
            ]);

            fputcsv($handle, []);

            // LIABILITIES
            fputcsv($handle, ['LIABILITIES']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount (KES)']);

            foreach ($report['liability_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    number_format($account['amount'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, [
                '',
                'TOTAL LIABILITIES',
                number_format($report['total_liabilities'], 2, '.', ''),
            ]);

            fputcsv($handle, []);

            // EQUITY
            fputcsv($handle, ['EQUITY']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount (KES)']);

            foreach ($report['equity_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    number_format($account['amount'], 2, '.', ''),
                ]);
            }

            fputcsv($handle, [
                '',
                'TOTAL EQUITY',
                number_format($report['total_equity'], 2, '.', ''),
            ]);

            fputcsv($handle, []);

            // FINAL POSITION
            fputcsv($handle, [
                '',
                'TOTAL LIABILITIES AND EQUITY',
                number_format(
                    $report['total_liabilities_and_equity'],
                    2,
                    '.',
                    ''
                ),
            ]);

            fputcsv($handle, [
                '',
                'TOTAL ASSETS',
                number_format($report['total_assets'], 2, '.', ''),
            ]);

            fputcsv($handle, [
                '',
                'BALANCING DIFFERENCE',
                number_format($report['difference'], 2, '.', ''),
            ]);

            fputcsv($handle, [
                '',
                'BALANCE STATUS',
                $report['is_balanced'] ? 'BALANCED' : 'NOT BALANCED',
            ]);

            fputcsv($handle, []);
            fputcsv($handle, [
                'Generated on',
                Carbon::now()->format('d M Y H:i:s'),
            ]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
