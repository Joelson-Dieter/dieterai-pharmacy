<?php

namespace App\Http\Controllers;

use App\Models\ExpenseCategory;
use App\Models\RecurringExpense;
use App\Models\Supplier;
use App\Services\RecurringExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Illuminate\Validation\Rule;
use Throwable;

class RecurringExpenseController extends Controller
{
    public function __construct(
        protected RecurringExpenseService $recurringExpenseService
    ) {
    }

    /**
     * Display recurring expenses.
     */
    public function index(Request $request): View
    {
        $query = RecurringExpense::query()
            ->with(['category', 'supplier'])
            ->withCount('expenses');

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($builder) use ($search) {
                $builder->where('recurring_number', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('payee_name', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('category')) {
            $query->where('expense_category_id', $request->input('category'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('frequency')) {
            $query->where('frequency', $request->input('frequency'));
        }

        $recurringExpenses = $query
            ->orderByRaw("
                CASE
                    WHEN status = 'active' THEN 0
                    WHEN status = 'paused' THEN 1
                    ELSE 2
                END
            ")
            ->orderBy('next_generation_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $summary = [
            'total' => RecurringExpense::count(),
            'active' => RecurringExpense::active()->count(),
            'paused' => RecurringExpense::paused()->count(),
            'completed' => RecurringExpense::completed()->count(),
            'due' => RecurringExpense::dueForGeneration()->count(),
        ];

        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        // Required by the frequency filter in the listing view.
        $frequencies = RecurringExpense::frequencies();

        return view('recurring-expenses.index', compact(
            'recurringExpenses',
            'summary',
            'categories',
            'frequencies'
        ));
    }

    /**
     * Show create form.
     */
    public function create(): View
    {
        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        $suppliers = Supplier::query()
            ->orderBy('name')
            ->get();

        $frequencies = RecurringExpense::frequencies();

        return view('recurring-expenses.create', compact(
            'categories',
            'suppliers',
            'frequencies'
        ));
    }

    /**
     * Store a recurring expense.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRecurringExpense($request);

        try {
            $recurring = $this->recurringExpenseService->create(
                $data,
                auth()->id()
            );

            return redirect()
                ->route('recurring-expenses.show', $recurring)
                ->with('success', 'Recurring expense created successfully.');
        } catch (Throwable $exception) {
            Log::error('Recurring expense creation failed.', [
                'user_id' => auth()->id(),
                'exception' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Unable to create the recurring expense. Please check the details and try again.'
                );
        }
    }

    /**
     * Display a recurring expense.
     */
    public function show(RecurringExpense $recurringExpense): View
    {
        $recurringExpense->load([
            'category',
            'supplier',
            'creator',
            'updater',
        ]);

        $expenses = $recurringExpense->expenses()
            ->with(['category', 'supplier'])
            ->latest('expense_date')
            ->latest('id')
            ->paginate(10);

        return view('recurring-expenses.show', compact(
            'recurringExpense',
            'expenses'
        ));
    }

    /**
     * Show edit form.
     */
    public function edit(
        RecurringExpense $recurringExpense
    ): View|RedirectResponse {
        if (!$recurringExpense->canBeEdited()) {
            return redirect()
                ->route('recurring-expenses.show', $recurringExpense)
                ->with(
                    'error',
                    'This recurring expense can no longer be edited.'
                );
        }

        $categories = ExpenseCategory::active()
            ->ordered()
            ->get();

        $suppliers = Supplier::query()
            ->orderBy('name')
            ->get();

        $frequencies = RecurringExpense::frequencies();

        return view('recurring-expenses.edit', compact(
            'recurringExpense',
            'categories',
            'suppliers',
            'frequencies'
        ));
    }

    /**
     * Update a recurring expense.
     */
    public function update(
        Request $request,
        RecurringExpense $recurringExpense
    ): RedirectResponse {
        $data = $this->validateRecurringExpense($request);

        try {
            $this->recurringExpenseService->update(
                $recurringExpense,
                $data,
                auth()->id()
            );

            return redirect()
                ->route('recurring-expenses.show', $recurringExpense)
                ->with('success', 'Recurring expense updated successfully.');
        } catch (Throwable $exception) {
            Log::error('Recurring expense update failed.', [
                'recurring_expense_id' => $recurringExpense->id,
                'user_id' => auth()->id(),
                'exception' => $exception->getMessage(),
            ]);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'Unable to update the recurring expense. Please try again.'
                );
        }
    }

    /**
     * Generate all due expenses for a template.
     */
    public function generate(
        RecurringExpense $recurringExpense
    ): RedirectResponse {
        try {
            $result = $this->recurringExpenseService->generateDue(
                $recurringExpense,
                auth()->id()
            );

            if (($result['generated'] ?? 0) === 0) {
                return back()->with(
                    'info',
                    'There are no expenses due for generation.'
                );
            }

            return redirect()
                ->route('recurring-expenses.show', $recurringExpense)
                ->with(
                    'success',
                    $result['generated'] . ' draft expense(s) generated successfully.'
                );
        } catch (Throwable $exception) {
            Log::error('Recurring expense generation failed.', [
                'recurring_expense_id' => $recurringExpense->id,
                'user_id' => auth()->id(),
                'exception' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Expense generation failed. Please review the recurring expense and try again.'
            );
        }
    }

    /**
     * Pause a recurring expense.
     */
    public function pause(
        RecurringExpense $recurringExpense
    ): RedirectResponse {
        try {
            $this->recurringExpenseService->pause(
                $recurringExpense,
                auth()->id()
            );

            return back()->with(
                'success',
                'Recurring expense paused successfully.'
            );
        } catch (Throwable $exception) {
            Log::error('Recurring expense pause failed.', [
                'recurring_expense_id' => $recurringExpense->id,
                'exception' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Unable to pause this recurring expense.'
            );
        }
    }

    /**
     * Resume a recurring expense.
     */
    public function resume(
        RecurringExpense $recurringExpense
    ): RedirectResponse {
        try {
            $this->recurringExpenseService->resume(
                $recurringExpense,
                auth()->id()
            );

            return back()->with(
                'success',
                'Recurring expense resumed successfully.'
            );
        } catch (Throwable $exception) {
            Log::error('Recurring expense resume failed.', [
                'recurring_expense_id' => $recurringExpense->id,
                'exception' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Unable to resume this recurring expense.'
            );
        }
    }

    /**
     * Complete a recurring expense.
     */
    public function complete(
        RecurringExpense $recurringExpense
    ): RedirectResponse {
        try {
            $this->recurringExpenseService->complete(
                $recurringExpense,
                auth()->id()
            );

            return back()->with(
                'success',
                'Recurring expense marked as completed.'
            );
        } catch (Throwable $exception) {
            Log::error('Recurring expense completion failed.', [
                'recurring_expense_id' => $recurringExpense->id,
                'exception' => $exception->getMessage(),
            ]);

            return back()->with(
                'error',
                'Unable to complete this recurring expense.'
            );
        }
    }

    /**
     * Validate recurring expense data.
     */
    protected function validateRecurringExpense(Request $request): array
    {
        return $request->validate([
            'expense_category_id' => [
                'required',
                'integer',
                Rule::exists('expense_categories', 'id')
                    ->where('is_active', true),
            ],

            'supplier_id' => [
                'nullable',
                'integer',
                'exists:suppliers,id',
            ],

            'payee_name' => ['nullable', 'string', 'max:180'],

            'payee_type' => [
                'required',
                Rule::in([
                    'supplier',
                    'landlord',
                    'employee',
                    'government',
                    'other',
                ]),
            ],

            'description' => ['required', 'string', 'max:255'],
            'reference_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],

            'currency' => ['required', 'string', 'size:3'],
            'exchange_rate' => ['required', 'numeric', 'gt:0'],

            'subtotal' => ['required', 'numeric', 'min:0'],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'vat_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'withholding_tax_rate' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],

            'frequency' => [
                'required',
                Rule::in(array_keys(RecurringExpense::frequencies())),
            ],

            'interval_count' => [
                'required',
                'integer',
                'min:1',
                'max:120',
            ],

            'start_date' => ['required', 'date'],

            'end_date' => [
                'nullable',
                'date',
                'after_or_equal:start_date',
            ],

            'payment_due_days' => [
                'required',
                'integer',
                'min:0',
                'max:365',
            ],
        ]);
    }
}
