<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Supplier;
use App\Services\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(
        protected ExpenseService $expenseService
    ) {
    }

    /**
     * Display the expense register.
     */
    public function index(Request $request): View
    {
        $query = Expense::query()
            ->with(['category', 'supplier']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('expense_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('reference_number', 'like', "%{$search}%")
                    ->orWhere('payee_name', 'like', "%{$search}%");
            });
        }

        if ($request->filled('category_id')) {
            $query->where(
                'expense_category_id',
                $request->input('category_id')
            );
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('payment_status')) {
            $query->where(
                'payment_status',
                $request->input('payment_status')
            );
        }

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

        $expenses = $query
            ->latest('expense_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summaryQuery = Expense::query();

        $summary = [
            'total' => (clone $summaryQuery)
                ->where('status', 'posted')
                ->sum('total_amount'),

            'paid' => (clone $summaryQuery)
                ->where('status', 'posted')
                ->sum('amount_paid'),

            'outstanding' => (clone $summaryQuery)
                ->where('status', 'posted')
                ->sum('balance_due'),

            'drafts' => (clone $summaryQuery)
                ->where('status', 'draft')
                ->count(),

            'posted' => (clone $summaryQuery)
                ->where('status', 'posted')
                ->count(),
        ];

        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        return view('expenses.index', compact(
            'expenses',
            'summary',
            'categories'
        ));
    }

    /**
     * Show the expense creation form.
     */
    public function create(): View
    {
        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        $suppliers = Supplier::active()
            ->orderBy('name')
            ->get();

        return view('expenses.create', compact(
            'categories',
            'suppliers'
        ));
    }

    /**
     * Store a new draft expense.
     */
    public function store(Request $request): RedirectResponse
    {
        $expense = $this->expenseService->createDraft(
            $request->all(),
            auth()->id()
        );

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', 'Expense saved as a draft successfully.');
    }

    /**
     * Display expense details, including payment history.
     */
    public function show(Expense $expense): View
    {
        $expense->load([
            'category',
            'supplier',
            'creator',
            'updater',
            'poster',
            'voider',

            'payments' => function ($query) {
                $query->with([
                    'creator',
                    'updater',
                    'poster',
                    'voider',
                ])
                ->latest('payment_date')
                ->latest('id');
            },
        ]);

        return view('expenses.show', compact('expense'));
    }

    /**
     * Show the expense editing form.
     */
    public function edit(Expense $expense): View|RedirectResponse
    {
        if (! $expense->canBeEdited()) {
            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', 'Only draft expenses can be edited.');
        }

        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        $suppliers = Supplier::active()
            ->orderBy('name')
            ->get();

        return view('expenses.edit', compact(
            'expense',
            'categories',
            'suppliers'
        ));
    }

    /**
     * Update a draft expense.
     */
    public function update(
        Request $request,
        Expense $expense
    ): RedirectResponse {
        $this->expenseService->updateDraft(
            $expense,
            $request->all(),
            auth()->id()
        );

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', 'Expense updated successfully.');
    }

    /**
     * Post a draft expense.
     */
    public function post(Expense $expense): RedirectResponse
    {
        $this->expenseService->post(
            $expense,
            auth()->id()
        );

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', 'Expense posted successfully.');
    }

    /**
     * Void a posted expense.
     */
    public function void(
        Request $request,
        Expense $expense
    ): RedirectResponse {
        $validated = $request->validate([
            'void_reason' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
        ]);

        $this->expenseService->void(
            $expense,
            $validated['void_reason'],
            auth()->id()
        );

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', 'Expense voided successfully.');
    }
}