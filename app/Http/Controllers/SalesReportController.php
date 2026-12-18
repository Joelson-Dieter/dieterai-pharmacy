<?php

namespace App\Http\Controllers;

use App\Models\PatientCustomer;
use App\Models\User;
use App\Services\Reports\SalesReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SalesReportController extends Controller
{
    public function __construct(
        private readonly SalesReportService $reportService
    ) {
    }

    /**
     * Display the Sales Report dashboard.
     */
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);

        $report = $this->reportService->generate($filters);

        return view('reports.sales.index', [
            'report' => $report,
            'filters' => $filters,
            'customers' => PatientCustomer::query()
                ->orderBy('first_name')
                ->get([
                    'id',
                    'first_name',
                    'middle_name',
                    'last_name',
                    'phone',
                ]),
            'cashiers' => User::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    /**
     * Display a print-friendly Sales Report.
     */
    public function print(Request $request)
    {
        $filters = $this->validatedFilters($request);

        $report = $this->reportService->generate($filters);

        return view('reports.sales.print', [
            'report' => $report,
            'filters' => $filters,
        ]);
    }

    /**
     * Export the Sales Report as CSV.
     */
    public function exportCsv(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);

        $report = $this->reportService->generate($filters);

        $start = Carbon::parse($filters['start_date'])->startOfDay();
        $end = Carbon::parse($filters['end_date'])->endOfDay();

        $sales = $this->reportService
            ->salesQuery($start, $end, $filters)
            ->with([
                'customer',
                'completer',
                'items',
            ])
            ->orderByDesc('sold_at')
            ->orderByDesc('id');

        $filename = 'sales-report-'
            . $filters['start_date']
            . '-to-'
            . $filters['end_date']
            . '.csv';

        return response()->streamDownload(
            function () use ($report, $sales) {
                $output = fopen('php://output', 'w');

                // UTF-8 BOM for Microsoft Excel compatibility.
                fwrite($output, "\xEF\xBB\xBF");

                /*
                |--------------------------------------------------------------------------
                | Report heading
                |--------------------------------------------------------------------------
                */

                fputcsv($output, ['DIETERAI PHARMACY']);
                fputcsv($output, ['SALES REPORT']);

                fputcsv($output, [
                    'Reporting Period',
                    $report['period']['start_date'],
                    'to',
                    $report['period']['end_date'],
                ]);

                fputcsv($output, []);

                /*
                |--------------------------------------------------------------------------
                | Financial summary
                |--------------------------------------------------------------------------
                */

                fputcsv($output, ['SALES SUMMARY']);
                fputcsv($output, ['Description', 'Amount (KES)']);

                $summary = $report['summary'];

                $summaryRows = [
                    ['Number of Transactions', $summary['transaction_count']],
                    ['Gross Sales', $summary['gross_sales']],
                    ['Sales Discounts', $summary['sales_discounts']],
                    ['Net Sales', $summary['net_sales']],
                    ['Sales Tax', $summary['sales_tax']],
                    ['Total Sales', $summary['total_sales']],
                    ['Cost of Goods Sold', $summary['cost_of_goods_sold']],
                    ['Gross Profit', $summary['gross_profit']],
                    ['Gross Profit Margin (%)', $summary['gross_profit_margin']],
                    ['Average Sale Value', $summary['average_sale_value']],
                    ['Outstanding Balance', $summary['outstanding_balance']],
                    ['Total Collections', $summary['total_collections']],
                    ['POS Collections', $summary['pos_collections']],
                    [
                        'Customer Account Collections',
                        $summary['customer_account_collections'],
                    ],
                ];

                foreach ($summaryRows as $row) {
                    fputcsv($output, $row);
                }

                fputcsv($output, []);

                /*
                |--------------------------------------------------------------------------
                | Collections by payment method
                |--------------------------------------------------------------------------
                */

                fputcsv($output, ['COLLECTIONS BY PAYMENT METHOD']);
                fputcsv($output, ['Payment Method', 'Amount (KES)']);

                foreach ($report['collections']['by_method'] as $method => $amount) {
                    fputcsv($output, [
                        ucfirst(str_replace('_', ' ', $method)),
                        $amount,
                    ]);
                }

                fputcsv($output, []);

                /*
                |--------------------------------------------------------------------------
                | Detailed sales register
                |--------------------------------------------------------------------------
                */

                fputcsv($output, ['DETAILED SALES REGISTER']);

                fputcsv($output, [
                    'Sale Number',
                    'Date',
                    'Customer',
                    'Cashier',
                    'Sale Status',
                    'Payment Status',
                    'Items',
                    'Subtotal (KES)',
                    'Discount (KES)',
                    'Tax (KES)',
                    'Total (KES)',
                    'Amount Paid (KES)',
                    'Balance Due (KES)',
                ]);

                foreach ($sales->cursor() as $sale) {
                    $customer = $sale->customer
                        ? trim(implode(' ', array_filter([
                            $sale->customer->first_name,
                            $sale->customer->middle_name,
                            $sale->customer->last_name,
                        ])))
                        : 'Walk-in Customer';

                    fputcsv($output, [
                        $sale->sale_number,
                        $sale->sold_at?->format('Y-m-d H:i:s'),
                        $customer,
                        $sale->completer?->name ?? 'Unknown cashier',
                        ucfirst($sale->sale_status),
                        ucfirst($sale->payment_status),
                        $sale->items->sum('quantity'),
                        $sale->subtotal,
                        $sale->discount_amount,
                        $sale->tax_amount,
                        $sale->total_amount,
                        $sale->amount_paid,
                        $sale->balance_due,
                    ]);
                }

                fclose($output);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=UTF-8',
            ]
        );
    }

    /**
     * Validate and prepare report filters.
     */
    private function validatedFilters(Request $request): array
    {
        $validated = $request->validate([
            'start_date' => [
                'nullable',
                'date',
            ],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'search' => [
                'nullable',
                'string',
                'max:100',
            ],

            'sale_status' => [
                'nullable',
                'in:completed,credit',
            ],

            'payment_status' => [
                'nullable',
                'in:paid,partial,unpaid',
            ],

            'payment_method' => [
                'nullable',
                'in:cash,mpesa,card,bank_transfer,other',
            ],

            'customer_id' => [
                'nullable',
                'integer',
                'exists:patients_customers,id',
            ],

            'cashier_id' => [
                'nullable',
                'integer',
                'exists:users,id',
            ],

            'medicine_id' => [
                'nullable',
                'integer',
                'exists:medicines,id',
            ],
        ]);

        $startDate = $validated['start_date']
            ?? now()->startOfMonth()->toDateString();

        $endDate = $validated['end_date']
            ?? now()->toDateString();

        return [
            'start_date' => $startDate,
            'end_date' => $endDate,
            'search' => $validated['search'] ?? null,
            'sale_status' => $validated['sale_status'] ?? null,
            'payment_status' => $validated['payment_status'] ?? null,
            'payment_method' => $validated['payment_method'] ?? null,
            'customer_id' => $validated['customer_id'] ?? null,
            'cashier_id' => $validated['cashier_id'] ?? null,
            'medicine_id' => $validated['medicine_id'] ?? null,
        ];
    }

    /**
     * Return the standard reporting period.
     */
    public static function defaultPeriod(): array
    {
        return [
            'start_date' => Carbon::now()
                ->startOfMonth()
                ->toDateString(),

            'end_date' => Carbon::now()->toDateString(),
        ];
    }
}
