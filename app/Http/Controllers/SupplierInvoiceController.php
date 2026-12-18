<?php

namespace App\Http\Controllers;

use App\Models\Medicine;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\SupplierInvoiceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierInvoiceController extends Controller
{
    public function __construct(
        protected SupplierInvoiceService $invoiceService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Register
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $query = SupplierInvoice::query()
            ->with(['supplier', 'stockReceipt', 'creator'])
            ->withCount('items')
            ->latest('invoice_date')
            ->latest('id');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('invoice_number', 'like', "%{$search}%")
                    ->orWhere('supplier_invoice_number', 'like', "%{$search}%")
                    ->orWhere('supplier_reference', 'like', "%{$search}%")
                    ->orWhereHas('supplier', function ($supplierQuery) use ($search) {
                        $supplierQuery
                            ->where('name', 'like', "%{$search}%")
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

        if ($request->filled('payment_status')) {
            $query->where('payment_status', $request->payment_status);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('invoice_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('invoice_date', '<=', $request->date_to);
        }

        $invoices = $query
            ->paginate(15)
            ->withQueryString();

        $totalInvoices = SupplierInvoice::count();

        $draftInvoices = SupplierInvoice::draft()->count();

        $pendingApprovalInvoices = SupplierInvoice::submitted()->count();

        $overdueInvoices = SupplierInvoice::overdue()->count();

        $outstandingBalance = SupplierInvoice::query()
            ->where('status', 'approved')
            ->sum('balance_due');

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('supplier-invoices.index', compact(
            'invoices',
            'totalInvoices',
            'draftInvoices',
            'pendingApprovalInvoices',
            'overdueInvoices',
            'outstandingBalance',
            'suppliers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Invoice
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return view('supplier-invoices.create', $this->formData());
    }

    /*
    |--------------------------------------------------------------------------
    | Store Invoice
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateInvoice($request);

        $invoice = $this->invoiceService->createDraft(
            $data,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-invoices.show', $invoice)
            ->with('success', 'Supplier invoice created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Show Invoice
    |--------------------------------------------------------------------------
    */

    public function show(SupplierInvoice $supplierInvoice): View
    {
        $supplierInvoice->load([
            'supplier',
            'stockReceipt',
            'items.medicine',
            'creator',
            'updater',
            'submitter',
            'approver',
            'rejecter',
            'canceller',
        ]);

        return view('supplier-invoices.show', [
            'invoice' => $supplierInvoice,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Invoice
    |--------------------------------------------------------------------------
    */

    public function edit(SupplierInvoice $supplierInvoice): View
    {
        if (!$supplierInvoice->canBeEdited()) {
            return redirect()
                ->route('supplier-invoices.show', $supplierInvoice)
                ->with('error', 'Only draft supplier invoices can be edited.');
        }

        $supplierInvoice->load([
            'supplier',
            'stockReceipt',
            'items.medicine',
        ]);

        return view(
            'supplier-invoices.edit',
            array_merge(
                ['invoice' => $supplierInvoice],
                $this->formData()
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Update Invoice
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        SupplierInvoice $supplierInvoice
    ): RedirectResponse {
        $data = $this->validateInvoice($request);

        $invoice = $this->invoiceService->updateDraft(
            $supplierInvoice,
            $data,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-invoices.show', $invoice)
            ->with('success', 'Supplier invoice updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Submit For Approval
    |--------------------------------------------------------------------------
    */

    public function submit(
        Request $request,
        SupplierInvoice $supplierInvoice
    ): RedirectResponse {
        $invoice = $this->invoiceService->submit(
            $supplierInvoice,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-invoices.show', $invoice)
            ->with('success', 'Supplier invoice submitted for approval.');
    }

    /*
    |--------------------------------------------------------------------------
    | Approve Invoice
    |--------------------------------------------------------------------------
    */

    public function approve(
        Request $request,
        SupplierInvoice $supplierInvoice
    ): RedirectResponse {
        $data = $request->validate([
            'approval_notes' => ['nullable', 'string', 'max:5000'],
        ]);

        $invoice = $this->invoiceService->approve(
            $supplierInvoice,
            (int) $request->user()->id,
            $data['approval_notes'] ?? null
        );

        return redirect()
            ->route('supplier-invoices.show', $invoice)
            ->with('success', 'Supplier invoice approved successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Reject Invoice
    |--------------------------------------------------------------------------
    */

    public function reject(
        Request $request,
        SupplierInvoice $supplierInvoice
    ): RedirectResponse {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'max:5000'],
        ]);

        $invoice = $this->invoiceService->reject(
            $supplierInvoice,
            (int) $request->user()->id,
            $data['rejection_reason']
        );

        return redirect()
            ->route('supplier-invoices.show', $invoice)
            ->with('success', 'Supplier invoice rejected.');
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Invoice
    |--------------------------------------------------------------------------
    */

    public function cancel(
        Request $request,
        SupplierInvoice $supplierInvoice
    ): RedirectResponse {
        $data = $request->validate([
            'cancellation_reason' => ['required', 'string', 'max:5000'],
        ]);

        $invoice = $this->invoiceService->cancel(
            $supplierInvoice,
            (int) $request->user()->id,
            $data['cancellation_reason']
        );

        return redirect()
            ->route('supplier-invoices.show', $invoice)
            ->with('success', 'Supplier invoice cancelled successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Download Invoice Attachment
    |--------------------------------------------------------------------------
    */

    public function downloadAttachment(
        SupplierInvoice $supplierInvoice
    ) {
        abort_unless($supplierInvoice->attachment_path, 404);

        abort_unless(
            Storage::disk('local')->exists($supplierInvoice->attachment_path),
            404
        );

        return Storage::disk('local')->download(
            $supplierInvoice->attachment_path,
            $supplierInvoice->attachment_original_name
                ?: basename($supplierInvoice->attachment_path)
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Form Data
    |--------------------------------------------------------------------------
    */

    protected function formData(): array
    {
        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $medicines = Medicine::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get([
                'id',
                'medicine_code',
                'name',
                'strength',
                'base_unit',
                'standard_purchase_price',
            ]);

        $stockReceipts = StockReceipt::query()
            ->where('status', 'confirmed')
            ->with('supplier:id,code,name')
            ->latest('received_at')
            ->get([
                'id',
                'receipt_number',
                'supplier_id',
                'supplier_invoice_number',
                'received_at',
                'total_amount',
            ]);

        return compact(
            'suppliers',
            'medicines',
            'stockReceipts'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Validation
    |--------------------------------------------------------------------------
    */

    protected function validateInvoice(Request $request): array
    {
        return $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'supplier_invoice_number' => [
                'required',
                'string',
                'max:100',
            ],

            'invoice_date' => [
                'required',
                'date',
            ],

            'due_date' => [
                'nullable',
                'date',
                'after_or_equal:invoice_date',
            ],

            'stock_receipt_id' => [
                'nullable',
                'integer',
                Rule::exists('stock_receipts', 'id')
                    ->where('status', 'confirmed'),
            ],

            'supplier_reference' => [
                'nullable',
                'string',
                'max:100',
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
                'max:999999999999',
            ],

            'other_charges' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999999',
            ],

            'description' => [
                'nullable',
                'string',
                'max:10000',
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

            'items.*.item_type' => [
                'required',
                Rule::in(['medicine', 'charge', 'expense']),
            ],

            'items.*.medicine_id' => [
                'nullable',
                'integer',
                'exists:medicines,id',
            ],

            'items.*.medicine_code' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.item_name' => [
                'nullable',
                'string',
                'max:255',
            ],

            'items.*.description' => [
                'nullable',
                'string',
                'max:1000',
            ],

            'items.*.strength' => [
                'nullable',
                'string',
                'max:100',
            ],

            'items.*.unit' => [
                'nullable',
                'string',
                'max:50',
            ],

            'items.*.quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],

            'items.*.unit_price' => [
                'required',
                'numeric',
                'min:0',
                'max:999999999999',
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

            'items.*.supplier_item_reference' => [
                'nullable',
                'string',
                'max:100',
            ],

            'items.*.notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);
    }
}
