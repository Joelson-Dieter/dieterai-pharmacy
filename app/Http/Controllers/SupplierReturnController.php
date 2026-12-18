<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\Supplier;
use App\Models\SupplierReturn;
use App\Services\SupplierReturnService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierReturnController extends Controller
{
    public function __construct(
        protected SupplierReturnService $supplierReturnService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Supplier Return Register
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $query = SupplierReturn::query()
            ->with(['supplier', 'creator'])
            ->withCount('items')
            ->latest('return_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($builder) use ($search) {
                $builder->where('return_number', 'like', "%{$search}%")
                    ->orWhere('supplier_reference', 'like', "%{$search}%")
                    ->orWhere('supplier_authorisation_number', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->supplier_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('return_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('return_date', '<=', $request->date_to);
        }

        $returns = $query->paginate(15)->withQueryString();

        $totalReturns = SupplierReturn::count();

        $draftReturns = SupplierReturn::where('status', 'draft')->count();

        $pendingApprovalReturns = SupplierReturn::where(
            'status',
            'pending_approval'
        )->count();

        $approvedReturns = SupplierReturn::where('status', 'approved')->count();

        $processedReturns = SupplierReturn::where('status', 'processed')->count();

        $totalReturnValue = (float) SupplierReturn::whereIn('status', [
            'approved',
            'processed',
        ])->sum('total_value');

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('supplier-returns.index', compact(
            'returns',
            'totalReturns',
            'draftReturns',
            'pendingApprovalReturns',
            'approvedReturns',
            'processedReturns',
            'totalReturnValue',
            'suppliers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Form
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return view('supplier-returns.create', $this->formData());
    }

    /*
    |--------------------------------------------------------------------------
    | Store Draft
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateReturn($request);

        $return = $this->supplierReturnService->createDraft(
            $data,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with('success', 'Supplier return created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Show Return
    |--------------------------------------------------------------------------
    */

    public function show(SupplierReturn $supplierReturn): View
    {
        $supplierReturn->load([
            'supplier',
            'items.medicine',
            'items.inventoryBatch',
            'creator',
            'updater',
            'submitter',
            'approver',
            'rejecter',
            'processor',
            'canceller',
        ]);

        return view('supplier-returns.show', [
            'supplierReturn' => $supplierReturn,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Form
    |--------------------------------------------------------------------------
    */

    public function edit(SupplierReturn $supplierReturn): View
    {
        abort_unless($supplierReturn->isDraft(), 403);

        $supplierReturn->load([
            'supplier',
            'items.medicine',
            'items.inventoryBatch',
        ]);

        return view('supplier-returns.edit', array_merge(
            $this->formData(),
            ['supplierReturn' => $supplierReturn]
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        SupplierReturn $supplierReturn
    ): RedirectResponse {
        $data = $this->validateReturn($request);

        $return = $this->supplierReturnService->updateDraft(
            $supplierReturn,
            $data,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with('success', 'Supplier return updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Submit For Approval
    |--------------------------------------------------------------------------
    */

    public function submit(
        Request $request,
        SupplierReturn $supplierReturn
    ): RedirectResponse {
        $return = $this->supplierReturnService->submit(
            $supplierReturn,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with('success', 'Supplier return submitted for approval.');
    }

    /*
    |--------------------------------------------------------------------------
    | Approve
    |--------------------------------------------------------------------------
    */

    public function approve(
        Request $request,
        SupplierReturn $supplierReturn
    ): RedirectResponse {
        $data = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $return = $this->supplierReturnService->approve(
            $supplierReturn,
            (int) $request->user()->id,
            $data['approval_notes'] ?? null
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with('success', 'Supplier return approved successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Reject
    |--------------------------------------------------------------------------
    */

    public function reject(
        Request $request,
        SupplierReturn $supplierReturn
    ): RedirectResponse {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:5000'],
        ]);

        $return = $this->supplierReturnService->reject(
            $supplierReturn,
            (int) $request->user()->id,
            $data['rejection_reason']
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with('success', 'Supplier return rejected.');
    }

    /*
    |--------------------------------------------------------------------------
    | Process Approved Return
    |--------------------------------------------------------------------------
    */

    public function process(
        Request $request,
        SupplierReturn $supplierReturn
    ): RedirectResponse {
        $return = $this->supplierReturnService->process(
            $supplierReturn,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with(
                'success',
                'Supplier return processed successfully. Inventory quantities and stock movements have been updated.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel
    |--------------------------------------------------------------------------
    */

    public function cancel(
        Request $request,
        SupplierReturn $supplierReturn
    ): RedirectResponse {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:5000'],
        ]);

        $return = $this->supplierReturnService->cancel(
            $supplierReturn,
            (int) $request->user()->id,
            $data['cancellation_reason']
        );

        return redirect()
            ->route('supplier-returns.show', $return)
            ->with('success', 'Supplier return cancelled successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Shared Form Data
    |--------------------------------------------------------------------------
    */

    protected function formData(): array
    {
        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'code',
                'name',
                'currency',
                'contact_person',
                'phone',
            ]);

        /*
         * Only batches with positive unreserved stock are offered.
         *
         * Expired batches remain selectable because expired stock
         * may legitimately need to be returned to its supplier.
         */

        $batches = InventoryBatch::query()
            ->with([
                'medicine:id,medicine_code,name,strength,base_unit,is_active',
                'supplier:id,code,name',
            ])
            ->whereNotNull('supplier_id')
            ->whereRaw('available_quantity > reserved_quantity')
            ->whereHas('medicine', function ($query) {
                $query->where('is_active', true);
            })
            ->orderBy('expiry_date')
            ->orderBy('id')
            ->get();

        return compact('suppliers', 'batches');
    }

    /*
    |--------------------------------------------------------------------------
    | Request Validation
    |--------------------------------------------------------------------------
    */

    protected function validateReturn(Request $request): array
    {
        return $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                'exists:suppliers,id',
            ],

            'return_date' => [
                'required',
                'date',
            ],

            'supplier_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'supplier_authorisation_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'return_reason' => [
                'required',
                'string',
                'max:100',
            ],

            'description' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'delivery_method' => [
                'nullable',
                'string',
                'max:50',
            ],

            'delivery_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'expected_collection_date' => [
                'nullable',
                'date',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'internal_notes' => [
                'nullable',
                'string',
                'max:10000',
            ],

            'items' => [
                'required',
                'array',
                'min:1',
            ],

            'items.*.medicine_id' => [
                'required',
                'integer',
                'exists:medicines,id',
            ],

            'items.*.inventory_batch_id' => [
                'required',
                'integer',
                'exists:inventory_batches,id',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'decimal:0,3',
            ],

            'items.*.unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.return_reason' => [
                'nullable',
                'string',
                'max:100',
            ],

            'items.*.item_condition' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'items.*.sort_order' => [
                'nullable',
                'integer',
                'min:0',
            ],
        ]);
    }
}
