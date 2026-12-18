<?php

namespace App\Http\Controllers\Accounting;

use App\Http\Controllers\Controller;
use App\Services\Accounting\CashFlowStatementReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CashFlowStatementReportController extends Controller
{
    public function __construct(
        protected CashFlowStatementReportService $cashFlowService
    ) {
    }

    /**
     * Display the cash flow statement.
     */
    public function index(Request $request)
    {
        $validated = $this->validateDates($request);

        $fromDate = $validated['from_date'];
        $toDate = $validated['to_date'];

        $report = $this->cashFlowService->generate(
            $fromDate,
            $toDate
        );

        return view('accounting.cash-flow.index', [
            'report' => $report,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    /**
     * Display the printable cash flow statement.
     */
    public function print(Request $request)
    {
        $validated = $this->validateDates($request);

        $fromDate = $validated['from_date'];
        $toDate = $validated['to_date'];

        $report = $this->cashFlowService->generate(
            $fromDate,
            $toDate
        );

        return view('accounting.cash-flow.print', [
            'report' => $report,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    /**
     * Export the cash flow statement to CSV.
     */
    public function csv(Request $request): StreamedResponse
    {
        $validated = $this->validateDates($request);

        $fromDate = $validated['from_date'];
        $toDate = $validated['to_date'];

        $report = $this->cashFlowService->generate(
            $fromDate,
            $toDate
        );

        $filename = 'cash-flow-statement-'
            . $fromDate . '-to-' . $toDate . '.csv';

        return response()->streamDownload(
            function () use ($report, $fromDate, $toDate) {
                $handle = fopen('php://output', 'w');

                /*
                |--------------------------------------------------------------------------
                | REPORT HEADER
                |--------------------------------------------------------------------------
                */

                fputcsv($handle, ['DIETERAI PHARMACY']);
                fputcsv($handle, ['STATEMENT OF CASH FLOWS']);
                fputcsv($handle, [
                    'Reporting Period',
                    Carbon::parse($fromDate)->format('d M Y')
                        . ' to '
                        . Carbon::parse($toDate)->format('d M Y'),
                ]);

                fputcsv($handle, []);
                fputcsv($handle, ['CASH FLOW SUMMARY']);
                fputcsv($handle, [
                    'Opening Cash and Cash Equivalents',
                    $report['opening_cash'],
                ]);

                /*
                |--------------------------------------------------------------------------
                | ACTIVITY SUMMARY
                |--------------------------------------------------------------------------
                */

                $sections = [
                    'Operating Activities' => $report['operating_activities'],
                    'Investing Activities' => $report['investing_activities'],
                    'Financing Activities' => $report['financing_activities'],
                    'Unclassified Activities' => $report['unclassified_activities'],
                ];

                foreach ($sections as $title => $activity) {
                    fputcsv($handle, []);
                    fputcsv($handle, [$title]);
                    fputcsv($handle, ['Total Inflows', $activity['total_inflows']]);
                    fputcsv($handle, ['Total Outflows', $activity['total_outflows']]);
                    fputcsv($handle, ['Net Cash Flow', $activity['net']]);
                }

                fputcsv($handle, []);
                fputcsv($handle, [
                    'Net Increase / Decrease in Cash',
                    $report['net_cash_movement'],
                ]);

                fputcsv($handle, [
                    'Calculated Closing Cash',
                    $report['closing_cash'],
                ]);

                fputcsv($handle, [
                    'Actual Ledger Closing Cash',
                    $report['actual_closing_cash'],
                ]);

                fputcsv($handle, [
                    'Reconciliation Difference',
                    $report['reconciliation_difference'],
                ]);

                fputcsv($handle, [
                    'Reconciliation Status',
                    $report['status'],
                ]);

                /*
                |--------------------------------------------------------------------------
                | DETAILED TRANSACTIONS
                |--------------------------------------------------------------------------
                */

                fputcsv($handle, []);
                fputcsv($handle, ['DETAILED CASH FLOW TRANSACTIONS']);

                fputcsv($handle, [
                    'Date',
                    'Journal Number',
                    'Description',
                    'Source Type',
                    'Source ID',
                    'Classification',
                    'Account Code',
                    'Account Name',
                    'Cash Inflow',
                    'Cash Outflow',
                    'Net Movement',
                ]);

                foreach ($report['transactions'] as $transaction) {
                    fputcsv($handle, [
                        $transaction['date'],
                        $transaction['entry_number'],
                        $transaction['description'],
                        $transaction['source_type'],
                        $transaction['source_id'],
                        ucfirst($transaction['classification']),
                        $transaction['account_code'],
                        $transaction['account_name'],
                        $transaction['inflow'],
                        $transaction['outflow'],
                        $transaction['net_amount'],
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | CASH ACCOUNT BALANCES
                |--------------------------------------------------------------------------
                */

                fputcsv($handle, []);
                fputcsv($handle, ['CASH AND BANK ACCOUNT RECONCILIATION']);

                fputcsv($handle, [
                    'Account Code',
                    'Account Name',
                    'Opening Balance',
                    'Cash Inflows',
                    'Cash Outflows',
                    'Net Movement',
                    'Closing Balance',
                ]);

                foreach ($report['cash_account_balances'] as $account) {
                    fputcsv($handle, [
                        $account['code'],
                        $account['name'],
                        $account['opening_balance'],
                        $account['total_inflows'],
                        $account['total_outflows'],
                        $account['net_movement'],
                        $account['closing_balance'],
                    ]);
                }

                fclose($handle);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }

    /**
     * Validate and normalize report dates.
     */
    protected function validateDates(Request $request): array
    {
        $validated = $request->validate([
            'from_date' => [
                'nullable',
                'date',
            ],
            'to_date' => [
                'nullable',
                'date',
                'after_or_equal:from_date',
            ],
        ]);

        $fromDate = $validated['from_date']
            ?? now()->startOfMonth()->toDateString();

        $toDate = $validated['to_date']
            ?? now()->toDateString();

        return [
            'from_date' => Carbon::parse($fromDate)->toDateString(),
            'to_date' => Carbon::parse($toDate)->toDateString(),
        ];
    }
}
