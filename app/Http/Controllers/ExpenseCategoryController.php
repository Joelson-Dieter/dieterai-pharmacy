<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\ExpenseCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseCategoryController extends Controller
{
    /**
     * Display the expense categories.
     */
    public function index(Request $request): View
    {
        $query = ExpenseCategory::with('account');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if ($request->filled('classification')) {
            $query->where('classification', $request->classification);
        }

        if ($request->filled('status')) {
            $query->where(
                'is_active',
                $request->status === 'active'
            );
        }

        $categories = $query
            ->ordered()
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => ExpenseCategory::count(),
            'active' => ExpenseCategory::active()->count(),
            'inactive' => ExpenseCategory::inactive()->count(),
            'operating' => ExpenseCategory::forClassification(
                'operating_expense'
            )->count(),
            'finance' => ExpenseCategory::forClassification(
                'finance_cost'
            )->count(),
            'stock_losses' => ExpenseCategory::forClassification(
                'stock_loss'
            )->count(),
        ];

        $classifications = ExpenseCategory::classifications();

        return view('expense-categories.index', compact(
            'categories',
            'summary',
            'classifications'
        ));
    }

    /**
     * Show the category creation form.
     */
    public function create(): View
    {
        $classifications = ExpenseCategory::classifications();
        $accounts = $this->eligibleAccounts();

        return view('expense-categories.create', compact(
            'classifications',
            'accounts'
        ));
    }

    /**
     * Store a new expense category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                'unique:expense_categories,name',
            ],
            'code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                'unique:expense_categories,code',
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'classification' => [
                'required',
                Rule::in(array_keys(
                    ExpenseCategory::classifications()
                )),
            ],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(
                    fn ($query) => $query
                        ->where('is_active', true)
                        ->whereIn('account_type', [
                            'expense',
                            'cost_of_goods_sold',
                        ])
                ),
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
            ],
        ], [
            'account_id.required' => 'Please assign a General Ledger expense account to this category.',
            'account_id.exists' => 'Please select an active expense account.',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        ExpenseCategory::create($validated);

        return redirect()
            ->route('expense-categories.index')
            ->with('success', 'Expense category created successfully.');
    }

    /**
     * Show the category editing form.
     */
    public function edit(ExpenseCategory $expenseCategory): View
    {
        $classifications = ExpenseCategory::classifications();
        $accounts = $this->eligibleAccounts();

        return view('expense-categories.edit', compact(
            'expenseCategory',
            'classifications',
            'accounts'
        ));
    }

    /**
     * Update an existing expense category.
     */
    public function update(
        Request $request,
        ExpenseCategory $expenseCategory
    ): RedirectResponse {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:120',
                Rule::unique('expense_categories', 'name')
                    ->ignore($expenseCategory->id),
            ],
            'code' => [
                'required',
                'string',
                'max:40',
                'alpha_dash',
                Rule::unique('expense_categories', 'code')
                    ->ignore($expenseCategory->id),
            ],
            'description' => [
                'nullable',
                'string',
                'max:2000',
            ],
            'classification' => [
                'required',
                Rule::in(array_keys(
                    ExpenseCategory::classifications()
                )),
            ],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where(
                    fn ($query) => $query
                        ->where('is_active', true)
                        ->whereIn('account_type', [
                            'expense',
                            'cost_of_goods_sold',
                        ])
                ),
            ],
            'sort_order' => [
                'nullable',
                'integer',
                'min:0',
                'max:4294967295',
            ],
        ], [
            'account_id.required' => 'Please assign a General Ledger expense account to this category.',
            'account_id.exists' => 'Please select an active expense account.',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;
        $validated['updated_by'] = auth()->id();

        $expenseCategory->update($validated);

        return redirect()
            ->route('expense-categories.index')
            ->with('success', 'Expense category updated successfully.');
    }

    /**
     * Activate or deactivate a category.
     */
    public function toggleStatus(
        ExpenseCategory $expenseCategory
    ): RedirectResponse {
        $expenseCategory->update([
            'is_active' => ! $expenseCategory->is_active,
            'updated_by' => auth()->id(),
        ]);

        $message = $expenseCategory->is_active
            ? 'Expense category activated successfully.'
            : 'Expense category deactivated successfully.';

        return redirect()
            ->route('expense-categories.index')
            ->with('success', $message);
    }

    /**
     * Get active accounts suitable for expense categories.
     */
    private function eligibleAccounts()
    {
        return Account::query()
            ->where('is_active', true)
            ->whereIn('account_type', [
                'expense',
                'cost_of_goods_sold',
            ])
            ->orderBy('code')
            ->get();
    }
}
