<?php

namespace App\Services\Reports;

use App\Models\CustomerAccountPayment;
use App\Models\PosSale;
use App\Models\PosSalePayment;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

class SalesReportService
{
    /**
     * Generate the sales report for the selected period and filters.
     */
    public function generate(array $filters): array
    {
        $start = Carbon::parse($filters['start_date'])
            ->startOfDay();

        $end = Carbon::parse($filters['end_date'])
            ->endOfDay();

        if ($start->gt($end)) {
            throw new \InvalidArgumentException(
                'The start date cannot be after the end date.'
            );
        }

        $salesQuery = $this->salesQuery($start, $end, $filters);

        $summary = $this->calculateSummary(
            clone $salesQuery
        );

        $collections = $this->calculateCollections(
            $start,
            $end
        );

        $summary['total_collections'] = $collections['total'];
        $summary['pos_collections'] = $collections['pos_total'];
        $summary['customer_account_collections'] =
            $collections['account_total'];

        $summary['collection_gap'] = round(
            $summary['net_sales'] + $summary['sales_tax']
            - $collections['total'],
            2
        );

        return [
            'period' => [
                'start_date' => $start->toDateString(),
                'end_date' => $end->toDateString(),
            ],

            'filters' => $filters,

            'summary' => $summary,

            'collections' => $collections,

            'daily_performance' => $this->calculateDailyPerformance(
                $start,
                $end,
                $filters
            ),

            'product_performance' => $this->calculateProductPerformance(
                $start,
                $end,
                $filters
            ),

            'cashier_performance' => $this->calculateCashierPerformance(
                $start,
                $end,
                $filters
            ),

            'customer_performance' => $this->calculateCustomerPerformance(
                $start,
                $end,
                $filters
            ),

            'sales' => (clone $salesQuery)
                ->with([
                    'customer',
                    'creator',
                    'completer',
                    'items',
                    'payments',
                ])
                ->withCount('items')
                ->orderByDesc('sold_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString(),

            'outstanding_sales' => $this->calculateOutstandingSales(
                $start,
                $end,
                $filters
            ),
        ];
    }

    /**
     * Build the recognised sales query.
     *
     * Draft and voided sales are excluded.
     */
    public function salesQuery(
        Carbon $start,
        Carbon $end,
        array $filters = []
    ): Builder {
        $query = PosSale::query()
            ->whereIn('sale_status', ['completed', 'credit'])
            ->whereBetween('sold_at', [$start, $end]);

        if (!empty($filters['search'])) {
            $query->search($filters['search']);
        }

        if (!empty($filters['sale_status'])) {
            $query->where(
                'sale_status',
                $filters['sale_status']
            );
        }

        if (!empty($filters['payment_status'])) {
            $query->where(
                'payment_status',
                $filters['payment_status']
            );
        }

        if (!empty($filters['customer_id'])) {
            $query->where(
                'customer_id',
                $filters['customer_id']
            );
        }

        if (!empty($filters['cashier_id'])) {
            $query->where(
                'completed_by',
                $filters['cashier_id']
            );
        }

        if (!empty($filters['payment_method'])) {
            $method = $filters['payment_method'];

            $query->where(function ($q) use ($method) {
                $q->whereHas('payments', function ($paymentQuery) use ($method) {
                    $paymentQuery
                        ->where('payment_status', 'completed')
                        ->where('payment_method', $method);
                })->orWhereHas(
                    'paymentAllocations.payment',
                    function ($paymentQuery) use ($method) {
                        $paymentQuery
                            ->where('payment_status', 'completed')
                            ->where('payment_method', $method);
                    }
                );
            });
        }

        if (!empty($filters['medicine_id'])) {
            $query->whereHas('items', function ($itemQuery) use ($filters) {
                $itemQuery->where(
                    'medicine_id',
                    $filters['medicine_id']
                );
            });
        }

        return $query;
    }

    /**
     * Calculate the main sales figures.
     */
    private function calculateSummary(Builder $sales): array
    {
        $grossSales = round(
            (float) (clone $sales)->sum('subtotal'),
            2
        );

        $discounts = round(
            (float) (clone $sales)->sum('discount_amount'),
            2
        );

        $tax = round(
            (float) (clone $sales)->sum('tax_amount'),
            2
        );

        $netSales = round(
            $grossSales - $discounts,
            2
        );

        $totalSales = round(
            (float) (clone $sales)->sum('total_amount'),
            2
        );

        $cogs = $this->calculateCostOfGoodsSold(
            (clone $sales)->select('pos_sales.id')
        );

        $grossProfit = round(
            $netSales - $cogs,
            2
        );

        $transactionCount = (clone $sales)->count();

        $paidSales = (clone $sales)
            ->where('payment_status', 'paid')
            ->count();

        $partialSales = (clone $sales)
            ->where('payment_status', 'partial')
            ->count();

        $unpaidSales = (clone $sales)
            ->where('payment_status', 'unpaid')
            ->count();

        $outstanding = round(
            (float) (clone $sales)->sum('balance_due'),
            2
        );

        return [
            'transaction_count' => $transactionCount,
            'gross_sales' => $grossSales,
            'sales_discounts' => $discounts,
            'net_sales' => $netSales,
            'sales_tax' => $tax,
            'total_sales' => $totalSales,
            'cost_of_goods_sold' => $cogs,
            'gross_profit' => $grossProfit,

            'gross_profit_margin' => $netSales > 0
                ? round(($grossProfit / $netSales) * 100, 2)
                : 0,

            'average_sale_value' => $transactionCount > 0
                ? round($totalSales / $transactionCount, 2)
                : 0,

            'paid_transactions' => $paidSales,
            'partial_transactions' => $partialSales,
            'unpaid_transactions' => $unpaidSales,

            'outstanding_balance' => $outstanding,
        ];
    }

    /**
     * Calculate actual collections by payment date.
     *
     * POS payments and customer account payments are separate
     * receipt records and are counted independently.
     */
    private function calculateCollections(
        Carbon $start,
        Carbon $end
    ): array {
        $posPayments = PosSalePayment::query()
            ->completed()
            ->whereBetween('paid_at', [$start, $end])
            ->get(['payment_method', 'amount']);

        $accountPayments = CustomerAccountPayment::query()
            ->completed()
            ->whereBetween('paid_at', [$start, $end])
            ->get(['payment_method', 'amount']);

        $posTotal = round(
            (float) $posPayments->sum('amount'),
            2
        );

        $accountTotal = round(
            (float) $accountPayments->sum('amount'),
            2
        );

        $methods = [];

        foreach ($posPayments->concat($accountPayments) as $payment) {
            $method = $payment->payment_method;

            $methods[$method] = ($methods[$method] ?? 0)
                + (float) $payment->amount;
        }

        foreach ($methods as $method => $amount) {
            $methods[$method] = round($amount, 2);
        }

        $total = round($posTotal + $accountTotal, 2);

        return [
            'total' => $total,
            'pos_total' => $posTotal,
            'account_total' => $accountTotal,
            'payment_count' => $posPayments->count()
                + $accountPayments->count(),
            'by_method' => $methods,
        ];
    }

    /**
     * Calculate COGS using batch allocation costs.
     *
     * Items without allocations use their stored unit_cost.
     */
    private function calculateCostOfGoodsSold(
        $salesSubquery
    ): float {
        $allocatedCost = DB::table('pos_sale_batch_allocations as allocations')
            ->join(
                'pos_sale_items as items',
                'items.id',
                '=',
                'allocations.pos_sale_item_id'
            )
            ->whereIn(
                'items.pos_sale_id',
                $salesSubquery
            )
            ->selectRaw(
                'COALESCE(SUM(allocations.quantity * allocations.unit_cost), 0) as total'
            )
            ->value('total');

        $unallocatedCost = DB::table('pos_sale_items as items')
            ->whereIn(
                'items.pos_sale_id',
                $salesSubquery
            )
            ->whereNotExists(function ($query) {
                $query->select(DB::raw(1))
                    ->from('pos_sale_batch_allocations as allocations')
                    ->whereColumn(
                        'allocations.pos_sale_item_id',
                        'items.id'
                    );
            })
            ->selectRaw(
                'COALESCE(SUM(items.quantity * items.unit_cost), 0) as total'
            )
            ->value('total');

        return round(
            (float) $allocatedCost + (float) $unallocatedCost,
            2
        );
    }

    /**
     * Daily sales performance.
     */
    private function calculateDailyPerformance(
        Carbon $start,
        Carbon $end,
        array $filters
    ): array {
        $sales = $this->salesQuery($start, $end, $filters);

        return (clone $sales)
            ->selectRaw('DATE(sold_at) as sale_date')
            ->selectRaw('COUNT(*) as transactions')
            ->selectRaw('SUM(subtotal) as gross_sales')
            ->selectRaw('SUM(discount_amount) as discounts')
            ->selectRaw('SUM(tax_amount) as tax')
            ->selectRaw('SUM(total_amount) as total_sales')
            ->selectRaw('SUM(amount_paid) as recorded_amount_paid')
            ->selectRaw('SUM(balance_due) as outstanding')
            ->groupByRaw('DATE(sold_at)')
            ->orderBy('sale_date')
            ->get()
            ->map(function ($row) {
                $row->gross_sales = round((float) $row->gross_sales, 2);
                $row->discounts = round((float) $row->discounts, 2);
                $row->tax = round((float) $row->tax, 2);
                $row->total_sales = round((float) $row->total_sales, 2);
                $row->recorded_amount_paid = round(
                    (float) $row->recorded_amount_paid,
                    2
                );
                $row->outstanding = round(
                    (float) $row->outstanding,
                    2
                );

                return $row;
            })
            ->values()
            ->all();
    }

    /**
     * Medicine/product performance.
     *
     * Uses historical medicine names stored on the sale items.
     */
    private function calculateProductPerformance(
        Carbon $start,
        Carbon $end,
        array $filters
    ): array {
        $sales = $this->salesQuery($start, $end, $filters)
            ->select('pos_sales.id');

        return DB::table('pos_sale_items as items')
            ->join('pos_sales as sales', 'sales.id', '=', 'items.pos_sale_id')
            ->leftJoin(
                'pos_sale_batch_allocations as allocations',
                'allocations.pos_sale_item_id',
                '=',
                'items.id'
            )
            ->whereIn('items.pos_sale_id', $sales)
            ->select('items.medicine_id')
            ->selectRaw('items.medicine_name as medicine_name')
            ->selectRaw('items.medicine_code as medicine_code')
            ->selectRaw('SUM(items.quantity) as quantity_sold')
            ->selectRaw('COUNT(DISTINCT sales.id) as transactions')
            ->selectRaw(
                'SUM(items.line_subtotal - items.discount_amount) as net_sales'
            )
            ->selectRaw(
                'SUM(CASE
                    WHEN allocations.id IS NULL
                    THEN items.quantity * items.unit_cost
                    ELSE allocations.quantity * allocations.unit_cost
                END) as cost_of_goods_sold'
            )
            ->groupBy(
                'items.medicine_id',
                'items.medicine_name',
                'items.medicine_code'
            )
            ->orderByDesc('quantity_sold')
            ->limit(50)
            ->get()
            ->map(function ($row) {
                $row->quantity_sold = round(
                    (float) $row->quantity_sold,
                    3
                );

                $row->net_sales = round(
                    (float) $row->net_sales,
                    2
                );

                $row->cost_of_goods_sold = round(
                    (float) $row->cost_of_goods_sold,
                    2
                );

                $row->gross_profit = round(
                    $row->net_sales - $row->cost_of_goods_sold,
                    2
                );

                return $row;
            })
            ->all();
    }

    /**
     * Cashier performance based on the completing user.
     */
    private function calculateCashierPerformance(
        Carbon $start,
        Carbon $end,
        array $filters
    ): array {
        $sales = $this->salesQuery($start, $end, $filters)
            ->select('pos_sales.id');

        return DB::table('pos_sales as sales')
            ->leftJoin('users', 'users.id', '=', 'sales.completed_by')
            ->whereIn('sales.id', $sales)
            ->select('sales.completed_by')
            ->selectRaw(
                "COALESCE(users.name, 'Unknown cashier') as cashier_name"
            )
            ->selectRaw('COUNT(*) as transactions')
            ->selectRaw('SUM(sales.subtotal) as gross_sales')
            ->selectRaw('SUM(sales.discount_amount) as discounts')
            ->selectRaw('SUM(sales.total_amount) as total_sales')
            ->selectRaw('SUM(sales.amount_paid) as recorded_amount_paid')
            ->groupBy('sales.completed_by', 'users.name')
            ->orderByDesc('total_sales')
            ->get()
            ->map(function ($row) {
                foreach ([
                    'gross_sales',
                    'discounts',
                    'total_sales',
                    'recorded_amount_paid',
                ] as $field) {
                    $row->{$field} = round(
                        (float) $row->{$field},
                        2
                    );
                }

                return $row;
            })
            ->all();
    }

    /**
     * Customer performance.
     */
    private function calculateCustomerPerformance(
        Carbon $start,
        Carbon $end,
        array $filters
    ): array {
        $sales = $this->salesQuery($start, $end, $filters)
            ->select('pos_sales.id');

        return DB::table('pos_sales as sales')
            ->leftJoin(
                'patients_customers as customers',
                'customers.id',
                '=',
                'sales.customer_id'
            )
            ->whereIn('sales.id', $sales)
            ->select('sales.customer_id')
            ->selectRaw("
                COALESCE(
                    CONCAT_WS(' ', customers.first_name, customers.middle_name, customers.last_name),
                    'Walk-in customer'
                ) as customer_name
            ")
            ->selectRaw('COUNT(*) as transactions')
            ->selectRaw('SUM(sales.total_amount) as total_sales')
            ->selectRaw('SUM(sales.amount_paid) as recorded_amount_paid')
            ->selectRaw('SUM(sales.balance_due) as outstanding')
            ->groupBy(
                'sales.customer_id',
                'customers.first_name',
                'customers.middle_name',
                'customers.last_name'
            )
            ->orderByDesc('total_sales')
            ->limit(50)
            ->get()
            ->map(function ($row) {
                foreach ([
                    'total_sales',
                    'recorded_amount_paid',
                    'outstanding',
                ] as $field) {
                    $row->{$field} = round(
                        (float) $row->{$field},
                        2
                    );
                }

                return $row;
            })
            ->all();
    }

    /**
     * Outstanding recognised sales.
     *
     * These are current balances for sales made within the selected period.
     */
    private function calculateOutstandingSales(
        Carbon $start,
        Carbon $end,
        array $filters
    ): array {
        return $this->salesQuery($start, $end, $filters)
            ->outstanding()
            ->with('customer')
            ->orderByDesc('balance_due')
            ->limit(100)
            ->get([
                'id',
                'sale_number',
                'customer_id',
                'sale_status',
                'total_amount',
                'amount_paid',
                'balance_due',
                'payment_status',
                'sold_at',
            ])
            ->map(function ($sale) {
                return [
                    'id' => $sale->id,
                    'sale_number' => $sale->sale_number,
                    'customer' => $sale->customer
                        ? trim(implode(' ', array_filter([
                            $sale->customer->first_name,
                            $sale->customer->middle_name,
                            $sale->customer->last_name,
                        ])))
                        : 'Walk-in Customer',
                                        'sale_status' => $sale->sale_status,
                    'total_amount' => (float) $sale->total_amount,
                    'amount_paid' => (float) $sale->amount_paid,
                    'balance_due' => (float) $sale->balance_due,
                    'payment_status' => $sale->payment_status,
                    'sold_at' => $sale->sold_at,
                ];
            })
            ->all();
    }
}
