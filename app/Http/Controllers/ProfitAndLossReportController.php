<?php

namespace App\Http\Controllers;

use App\Services\Accounting\ProfitAndLossReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProfitAndLossReportController extends Controller
{
    public function __construct(
        protected ProfitAndLossReportService $reportService
    ) {
    }

    /**
     * Display the Profit and Loss report.
     */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $fromDate = $validated['from_date']
            ?? Carbon::now()->startOfMonth()->toDateString();

        $toDate = $validated['to_date']
            ?? Carbon::now()->toDateString();

        $report = $this->reportService->generate(
            $fromDate,
            $toDate
        );

        return view('accounting.profit-and-loss.index', [
            'report' => $report,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    /**
     * Display a printable Profit and Loss report.
     */
    public function print(Request $request)
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $fromDate = $validated['from_date']
            ?? Carbon::now()->startOfMonth()->toDateString();

        $toDate = $validated['to_date']
            ?? Carbon::now()->toDateString();

        $report = $this->reportService->generate(
            $fromDate,
            $toDate
        );

        return view('accounting.profit-and-loss.print', [
            'report' => $report,
            'fromDate' => $fromDate,
            'toDate' => $toDate,
        ]);
    }

    /**
     * Export the Profit and Loss report to CSV.
     */
    public function csv(Request $request): StreamedResponse
    {
        $validated = $request->validate([
            'from_date' => ['nullable', 'date'],
            'to_date' => ['nullable', 'date', 'after_or_equal:from_date'],
        ]);

        $fromDate = $validated['from_date']
            ?? Carbon::now()->startOfMonth()->toDateString();

        $toDate = $validated['to_date']
            ?? Carbon::now()->toDateString();

        $report = $this->reportService->generate(
            $fromDate,
            $toDate
        );

        $filename = 'profit-and-loss-' . $fromDate . '-to-' . $toDate . '.csv';

        return response()->streamDownload(function () use ($report, $fromDate, $toDate) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM for Excel compatibility.
            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['PROFIT AND LOSS STATEMENT']);
            fputcsv($handle, ['Period', $fromDate . ' to ' . $toDate]);
            fputcsv($handle, []);

            fputcsv($handle, ['INCOME']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount']);

            foreach ($report['income_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    $account['amount'],
                ]);
            }

            fputcsv($handle, ['Total Revenue', '', $report['gross_revenue']]);
            fputcsv($handle, []);

            fputcsv($handle, ['SALES DISCOUNTS AND RETURNS']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount']);

            foreach ($report['discount_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    $account['amount'],
                ]);
            }

            fputcsv($handle, [
                'Net Revenue',
                '',
                $report['net_revenue'],
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['COST OF SALES']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount']);

            foreach ($report['cost_of_sales_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    $account['amount'],
                ]);
            }

            fputcsv($handle, [
                'Total Cost of Sales',
                '',
                $report['total_cost_of_sales'],
            ]);

            fputcsv($handle, [
                'GROSS PROFIT',
                '',
                $report['gross_profit'],
            ]);
            fputcsv($handle, []);

            fputcsv($handle, ['OPERATING EXPENSES']);
            fputcsv($handle, ['Account Code', 'Account Name', 'Amount']);

            foreach ($report['operating_expense_accounts'] as $account) {
                fputcsv($handle, [
                    $account['code'],
                    $account['name'],
                    $account['amount'],
                ]);
            }

            fputcsv($handle, [
                'Total Operating Expenses',
                '',
                $report['total_operating_expenses'],
            ]);

            fputcsv($handle, [
                'NET PROFIT / (LOSS)',
                '',
                $report['net_profit'],
            ]);

            fputcsv($handle, []);
            fputcsv($handle, [
                'Gross Profit Margin (%)',
                $report['gross_profit_margin'],
            ]);
            fputcsv($handle, [
                'Net Profit Margin (%)',
                $report['net_profit_margin'],
            ]);

            if ($report['is_loss']) {
                fputcsv($handle, ['Business Performance', 'YOUR PHARMACY IS RUNNING AT A LOSS']);
            } elseif ($report['is_break_even']) {
                fputcsv($handle, ['Business Performance', 'BREAK EVEN']);
            } else {
                fputcsv($handle, ['Business Performance', 'YOUR PHARMACY IS OPERATING AT A PROFIT']);
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
