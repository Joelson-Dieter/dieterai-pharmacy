<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\MedicineCategory;
use App\Models\StockReconciliation;
use App\Models\StockReconciliationItem;
use App\Services\StockAdjustmentService;
use App\Services\StockReconciliationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class StockReconciliationController extends Controller
{
    public function __construct(
        protected StockReconciliationService $reconciliationService,
        protected StockAdjustmentService $adjustmentService
    ) {
    }

    /**
     * Display all stock reconciliations.
     */
    public function index(Request $request): View
    {
        $query = StockReconciliation::query()
            ->with(['category', 'creator', 'assignee'])
            ->withCount('items')
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('reconciliation_number', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('type')) {
            $query->where('reconciliation_type', $request->type);
        }

        $reconciliations = $query->paginate(15)->withQueryString();

        $totalReconciliations = StockReconciliation::count();

        $draftReconciliations = StockReconciliation::where(
            'status',
            'draft'
        )->count();

        $activeReconciliations = StockReconciliation::whereIn('status', [
            'counting',
            'submitted',
            'under_review',
            'adjustment_pending',
        ])->count();

        $completedReconciliations = StockReconciliation::where(
            'status',
            'completed'
        )->count();

        return view('stock-reconciliations.index', compact(
            'reconciliations',
            'totalReconciliations',
            'draftReconciliations',
            'activeReconciliations',
            'completedReconciliations'
        ));
    }

    /**
     * Show the reconciliation creation form.
     */
    public function create(): View
    {
        $categories = MedicineCategory::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'medicine_code', 'name']);

        return view('stock-reconciliations.create', compact(
            'categories',
            'medicines'
        ));
    }

    /**
     * Create a draft reconciliation.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => [
                'required',
                'string',
                'max:150',
            ],

            'reconciliation_type' => [
                'required',
                Rule::in([
                    'full',
                    'category',
                    'medicine',
                    'spot',
                    'cycle',
                ]),
            ],

            'medicine_category_id' => [
                'nullable',
                'integer',
                'exists:medicine_categories,id',
            ],

            'blind_count' => [
                'nullable',
                'boolean',
            ],

            'description' => [
                'nullable',
                'string',
            ],

            'counting_instructions' => [
                'nullable',
                'string',
            ],
        ]);

        /*
         * Category reconciliation requires a category.
         */
        if (
            $validated['reconciliation_type'] === 'category'
            && empty($validated['medicine_category_id'])
        ) {
            return back()
                ->withErrors([
                    'medicine_category_id' =>
                        'Select a medicine category for this reconciliation.',
                ])
                ->withInput();
        }

        /*
         * Generate a unique reconciliation reference.
         *
         * REC- + 26-character ULID = 30 characters.
         * This matches the reconciliation_number database column.
         */
        do {
            $reconciliationNumber = 'REC-' . (string) Str::ulid();

        } while (
            StockReconciliation::where(
                'reconciliation_number',
                $reconciliationNumber
            )->exists()
        );

        /*
         * Create the reconciliation as a draft.
         *
         * No inventory quantities are changed at this stage.
         */
        $reconciliation = StockReconciliation::create([
            'reconciliation_number' => $reconciliationNumber,
            'title' => $validated['title'],
            'reconciliation_type' => $validated['reconciliation_type'],
            'medicine_category_id' => $validated['medicine_category_id'] ?? null,
            'blind_count' => $request->boolean('blind_count'),
            'description' => $validated['description'] ?? null,
            'counting_instructions' => $validated['counting_instructions'] ?? null,
            'status' => 'draft',
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        return redirect()
            ->route('stock-reconciliations.show', $reconciliation)
            ->with(
                'success',
                'Stock reconciliation draft created successfully.'
            );
    }

    /**
     * Display reconciliation details and its count items.
     */
    public function show(
        StockReconciliation $stockReconciliation
    ): View {
        $stockReconciliation->load([
            'category',
            'creator',
            'assignee',
            'submitter',
            'reviewer',
            'completer',
            'stockAdjustment',
            'items.medicine',
            'items.inventoryBatch',
            'items.counter',
            'items.recounter',
        ]);

        return view('stock-reconciliations.show', [
            'reconciliation' => $stockReconciliation,
        ]);
    }

    /**
     * Start the reconciliation and generate its batch count list.
     */
    public function start(
        Request $request,
        StockReconciliation $stockReconciliation
    ): RedirectResponse {
        $validated = $request->validate([
            'medicine_ids' => [
                'nullable',
                'array',
            ],

            'medicine_ids.*' => [
                'integer',
                'exists:medicines,id',
            ],

            'batch_ids' => [
                'nullable',
                'array',
            ],

            'batch_ids.*' => [
                'integer',
                'exists:inventory_batches,id',
            ],
        ]);

        try {
            $this->reconciliationService->start(
                $stockReconciliation,
                $request->user(),
                [
                    'medicine_ids' => $validated['medicine_ids'] ?? [],
                    'batch_ids' => $validated['batch_ids'] ?? [],
                ]
            );

            return redirect()
                ->route('stock-reconciliations.show', $stockReconciliation)
                ->with(
                    'success',
                    'Reconciliation started. The stock count list is ready.'
                );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Record the first physical count for a batch.
     */
    public function recordCount(
        Request $request,
        StockReconciliation $stockReconciliation,
        StockReconciliationItem $item
    ): RedirectResponse {
        $validated = $request->validate([
            'quantity' => [
                'required',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->reconciliationService->recordCount(
                $stockReconciliation,
                $item,
                (float) $validated['quantity'],
                $request->user(),
                $validated['notes'] ?? null
            );

            return back()->with(
                'success',
                'Physical count recorded successfully.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Request a recount for an item.
     */
    public function requestRecount(
        Request $request,
        StockReconciliation $stockReconciliation,
        StockReconciliationItem $item
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->reconciliationService->requestRecount(
                $stockReconciliation,
                $item,
                $request->user(),
                $validated['reason'] ?? null
            );

            return back()->with(
                'success',
                'Recount requested successfully.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Record the recount quantity.
     */
    public function recordRecount(
        Request $request,
        StockReconciliation $stockReconciliation,
        StockReconciliationItem $item
    ): RedirectResponse {
        $validated = $request->validate([
            'quantity' => [
                'required',
                'numeric',
                'min:0',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->reconciliationService->recordRecount(
                $stockReconciliation,
                $item,
                (float) $validated['quantity'],
                $request->user(),
                $validated['notes'] ?? null
            );

            return back()->with(
                'success',
                'Recount recorded successfully.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Submit completed counts for review.
     */
    public function submit(
        Request $request,
        StockReconciliation $stockReconciliation
    ): RedirectResponse {
        try {
            $this->reconciliationService->submit(
                $stockReconciliation,
                $request->user()
            );

            return back()->with(
                'success',
                'Reconciliation submitted for review.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Begin reviewing a submitted reconciliation.
     */
    public function beginReview(
        Request $request,
        StockReconciliation $stockReconciliation
    ): RedirectResponse {
        try {
            $this->reconciliationService->beginReview(
                $stockReconciliation,
                $request->user()
            );

            return back()->with(
                'success',
                'Reconciliation review started.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Approve the reconciliation review and prepare a stock adjustment.
     */
    public function approve(
        Request $request,
        StockReconciliation $stockReconciliation
    ): RedirectResponse {
        $validated = $request->validate([
            'approval_notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->reconciliationService->approveAndPrepareAdjustment(
                $stockReconciliation,
                $request->user(),
                $this->adjustmentService,
                $validated['approval_notes'] ?? null
            );

            $stockReconciliation->refresh();

            if ($stockReconciliation->isCompleted()) {
                return back()->with(
                    'success',
                    'Reconciliation completed. No stock discrepancies required adjustment.'
                );
            }

            return back()->with(
                'success',
                'Reconciliation reviewed. A stock adjustment has been prepared and submitted for approval.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Reject a reconciliation during review.
     */
    public function reject(
        Request $request,
        StockReconciliation $stockReconciliation
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->reconciliationService->reject(
                $stockReconciliation,
                $request->user(),
                $validated['reason']
            );

            return back()->with(
                'success',
                'Reconciliation rejected.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }

    /**
     * Cancel a draft or active counting session.
     */
    public function cancel(
        Request $request,
        StockReconciliation $stockReconciliation
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->reconciliationService->cancel(
                $stockReconciliation,
                $request->user(),
                $validated['reason']
            );

            return back()->with(
                'success',
                'Reconciliation cancelled.'
            );

        } catch (Throwable $exception) {
            report($exception);

            return back()->with(
                'error',
                $exception->getMessage()
            );
        }
    }
}
