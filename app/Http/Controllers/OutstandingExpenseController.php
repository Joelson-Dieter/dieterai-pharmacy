<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutstandingExpenseController extends Controller
{
    /**
     * Display posted expenses with outstanding balances.
     */
    public function index(Request $request): View
    {
        $today = now()->toDateString();

        /*
         * Base query:
         * Only posted expenses with a remaining balance.
         * Draft and voided expenses are excluded.
         */
        $baseQuery = Expense::query()
            ->where('status', 'posted')
            ->whereIn('payment_status', ['unpaid', 'partially_paid'])
            ->where('balance_due', '>', 0);

        /*
         * Overall outstanding summary.
         * These keys match resources/views/expenses/outstanding.blade.php.
         */
        $summary = [
            'outstanding' => (clone $baseQuery)
                ->sum('balance_due'),

            'unpaid' => (clone $baseQuery)
                ->where('payment_status', 'unpaid')
                ->count(),

            'partially_paid' => (clone $baseQuery)
                ->where('payment_status', 'partially_paid')
                ->count(),

            'overdue' => (clone $baseQuery)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->count(),

            'overdue_amount' => (clone $baseQuery)
                ->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today)
                ->sum('balance_due'),
        ];

        /*
         * Outstanding expenses listing.
         */
        $query = (clone $baseQuery)
            ->with([
                'category',
                'supplier',
            ])
            ->withSum([
                'payments as posted_withholding_tax' => function ($paymentQuery) {
                    $paymentQuery->where('status', 'posted');
                },
            ], 'withholding_tax_amount');

        /*
         * Search by expense number, description,
         * reference, payee, supplier or category.
         */
        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('expense_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('payee_name', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        /*
         * Category filter.
         */
        if ($request->filled('category')) {
            $query->where(
                'expense_category_id',
                $request->input('category')
            );
        }

        /*
         * Payment status filter.
         */
        if ($request->filled('payment_status')) {
            $query->where(
                'payment_status',
                $request->input('payment_status')
            );
        }

        /*
         * Expense date filters.
         */
        if ($request->filled('date_from')) {
            $query->whereDate(
                'expense_date',
                '>=',
                $request->input('date_from')
            );
        }

        if ($request->filled('date_to')) {
            $query->whereDate(
                'expense_date',
                '<=',
                $request->input('date_to')
            );
        }

        /*
         * Due date filters.
         */
        if ($request->filled('due_from')) {
            $query->whereDate(
                'due_date',
                '>=',
                $request->input('due_from')
            );
        }

        if ($request->filled('due_to')) {
            $query->whereDate(
                'due_date',
                '<=',
                $request->input('due_to')
            );
        }

        /*
         * Show overdue expenses only.
         */
        if ($request->boolean('overdue')) {
            $query->whereNotNull('due_date')
                ->whereDate('due_date', '<', $today);
        }

        /*
         * Sort and paginate.
         * Overdue expenses appear first, followed by the
         * nearest due date. Expenses without due dates appear last.
         */
        $expenses = $query
            ->orderByRaw(
                'CASE WHEN due_date IS NOT NULL AND due_date < ? THEN 0 ELSE 1 END',
                [$today]
            )
            ->orderByRaw(
                'CASE WHEN due_date IS NULL THEN 1 ELSE 0 END'
            )
            ->orderBy('due_date')
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        /*
         * Active categories for the filter dropdown.
         */
        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        return view('expenses.outstanding', compact(
            'expenses',
            'summary',
            'categories'
        ));
    }
}
