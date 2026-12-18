<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchaseOrderService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PurchaseOrderController extends Controller
{
    public function __construct(
        protected PurchaseOrderService $purchaseOrderService
    ) {
    }

    /**
     * Display purchase orders.
     */
    public function index(Request $request): View
    {
        $query = PurchaseOrder::query()
            ->with(['supplier', 'creator'])
            ->withCount('items')
            ->latest();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('supplier_reference', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('supplier_id')) {
            $query->where('supplier_id', $request->input('supplier_id'));
        }

        if ($request->filled('date_from')) {
            $query->whereDate('order_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('order_date', '<=', $request->input('date_to'));
        }

        $purchaseOrders = $query
            ->paginate(15)
            ->withQueryString();

        $totalOrders = PurchaseOrder::count();

        $draftOrders = PurchaseOrder::draft()->count();

        $pendingApprovalOrders = PurchaseOrder::pendingApproval()->count();

        $approvedOrders = PurchaseOrder::whereIn('status', [
            'approved',
            'sent',
        ])->count();

        $receivingOrders = PurchaseOrder::whereIn('status', [
            'partially_received',
            'received',
        ])->count();

        $completedOrders = PurchaseOrder::completed()->count();

        $totalOrderValue = (float) PurchaseOrder::query()
            ->whereNotIn('status', ['cancelled', 'rejected'])
            ->sum('grand_total');

        // The supplier table uses "code", not "supplier_code".
        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('purchase-orders.index', compact(
            'purchaseOrders',
            'totalOrders',
            'draftOrders',
            'pendingApprovalOrders',
            'approvedOrders',
            'receivingOrders',
            'completedOrders',
            'totalOrderValue',
            'suppliers'
        ));
    }

    /**
     * Show the purchase order creation form.
     */
    public function create(): View
    {
        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'medicine_code',
                'name',
                'generic_name',
                'brand_name',
                'strength',
                'base_unit',
                'standard_purchase_price',
            ]);

        return view('purchase-orders.create', compact(
            'suppliers',
            'medicines'
        ));
    }

    /**
     * Store a new purchase order.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePurchaseOrder($request);

        try {
            $purchaseOrder = $this->purchaseOrderService->createDraft(
                $validated,
                $request->user()
            );

            return redirect()
                ->route('purchase-orders.show', $purchaseOrder)
                ->with('success', 'Purchase order created successfully.');

        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    /**
     * Display purchase order details.
     */
    public function show(PurchaseOrder $purchaseOrder): View
    {
        $purchaseOrder->load([
            'supplier',
            'items.medicine',
            'creator',
            'updater',
            'submitter',
            'approver',
            'rejecter',
            'canceller',
        ]);

        return view('purchase-orders.show', [
            'purchaseOrder' => $purchaseOrder,
        ]);
    }

    /**
     * Show the purchase order editing form.
     */
    public function edit(PurchaseOrder $purchaseOrder): View
    {
        abort_unless($purchaseOrder->canBeEdited(), 403);

        $purchaseOrder->load([
            'supplier',
            'items.medicine',
        ]);

        // Include the selected supplier even if it has since been deactivated.
        $suppliers = Supplier::query()
            ->where(function ($query) use ($purchaseOrder) {
                $query->where('is_active', true)
                    ->orWhere('id', $purchaseOrder->supplier_id);
            })
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'medicine_code',
                'name',
                'generic_name',
                'brand_name',
                'strength',
                'base_unit',
                'standard_purchase_price',
            ]);

        return view('purchase-orders.edit', compact(
            'purchaseOrder',
            'suppliers',
            'medicines'
        ));
    }

    /**
     * Update a draft or rejected purchase order.
     */
    public function update(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $validated = $this->validatePurchaseOrder($request);

        try {
            $purchaseOrder = $this->purchaseOrderService->updateDraft(
                $purchaseOrder,
                $validated,
                $request->user()
            );

            return redirect()
                ->route('purchase-orders.show', $purchaseOrder)
                ->with('success', 'Purchase order updated successfully.');

        } catch (RuntimeException $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    /**
     * Submit a purchase order for approval.
     */
    public function submit(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        try {
            $this->purchaseOrderService->submit(
                $purchaseOrder,
                $request->user()
            );

            return back()->with(
                'success',
                'Purchase order submitted for approval.'
            );

        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Approve a submitted purchase order.
     */
    public function approve(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $validated = $request->validate([
            'approval_notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->purchaseOrderService->approve(
                $purchaseOrder,
                $request->user(),
                $validated['approval_notes'] ?? null
            );

            return back()->with(
                'success',
                'Purchase order approved successfully.'
            );

        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Reject a submitted purchase order.
     */
    public function reject(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->purchaseOrderService->reject(
                $purchaseOrder,
                $request->user(),
                $validated['reason']
            );

            return back()->with(
                'success',
                'Purchase order rejected successfully.'
            );

        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Mark an approved purchase order as sent to the supplier.
     */
    public function markSent(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $validated = $request->validate([
            'supplier_reference' => [
                'nullable',
                'string',
                'max:100',
            ],
        ]);

        try {
            $this->purchaseOrderService->markSent(
                $purchaseOrder,
                $request->user(),
                $validated['supplier_reference'] ?? null
            );

            return back()->with(
                'success',
                'Purchase order marked as sent to the supplier.'
            );

        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /**
     * Cancel an eligible purchase order.
     */
    public function cancel(
        Request $request,
        PurchaseOrder $purchaseOrder
    ): RedirectResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'max:2000',
            ],
        ]);

        try {
            $this->purchaseOrderService->cancel(
                $purchaseOrder,
                $request->user(),
                $validated['reason']
            );

            return back()->with(
                'success',
                'Purchase order cancelled successfully.'
            );

        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    /**
     * Validate purchase order header and item data.
     */
    private function validatePurchaseOrder(Request $request): array
    {
        return $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                'exists:suppliers,id',
            ],

            'order_date' => [
                'required',
                'date',
            ],

            'expected_delivery_date' => [
                'nullable',
                'date',
                'after_or_equal:order_date',
            ],

            'currency' => [
                'required',
                'string',
                'size:3',
                'regex:/^[A-Za-z]{3}$/',
            ],

            'exchange_rate' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],

            'shipping_cost' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999999',
            ],

            'other_charges' => [
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999999',
            ],

            'supplier_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'delivery_address' => [
                'nullable',
                'string',
                'max:255',
            ],

            'delivery_contact_person' => [
                'nullable',
                'string',
                'max:150',
            ],

            'delivery_contact_phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'payment_terms' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'delivery_terms' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'internal_notes' => [
                'nullable',
                'string',
                'max:5000',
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

            'items.*.ordered_quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],

            'items.*.unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
                'max:9999999999999',
            ],

            'items.*.discount_percentage' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'items.*.tax_name' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.tax_rate' => [
                'nullable',
                'numeric',
                'between:0,100',
            ],

            'items.*.expected_delivery_date' => [
                'nullable',
                'date',
            ],

            'items.*.description' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);
    }
}
