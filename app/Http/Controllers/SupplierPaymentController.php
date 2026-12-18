<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierPayment;
use App\Services\SupplierPaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Validation\Rule;

class SupplierPaymentController extends Controller
{
    public function __construct(
        protected SupplierPaymentService $paymentService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Register
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): View
    {
        $query = SupplierPayment::query()
            ->with(['supplier', 'creator'])
            ->withCount('allocations');

        if ($request->filled('search')) {
            $search = trim($request->search);

            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('payment_reference', 'like', "%{$search}%")
                    ->orWhere('mpesa_transaction_code', 'like', "%{$search}%")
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

        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        $payments = $query
            ->latest('payment_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $totalPayments = SupplierPayment::count();

        $draftPayments = SupplierPayment::where('status', 'draft')->count();

        $postedPayments = SupplierPayment::where('status', 'posted')->count();

        $voidedPayments = SupplierPayment::where('status', 'voided')->count();

        $totalPostedAmount = SupplierPayment::where('status', 'posted')
            ->sum('amount');

        $totalUnallocated = SupplierPayment::where('status', 'posted')
            ->sum('unallocated_amount');

        $suppliers = Supplier::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'code', 'name']);

        return view('supplier-payments.index', compact(
            'payments',
            'totalPayments',
            'draftPayments',
            'postedPayments',
            'voidedPayments',
            'totalPostedAmount',
            'totalUnallocated',
            'suppliers'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Create Payment Form
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return view('supplier-payments.create', $this->formData());
    }

    /*
    |--------------------------------------------------------------------------
    | Store Draft Payment
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatePayment($request);

        $payment = $this->paymentService->createDraft(
            $data,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-payments.show', $payment)
            ->with('success', 'Supplier payment draft created successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Show Payment
    |--------------------------------------------------------------------------
    */

    public function show(SupplierPayment $supplierPayment): View
    {
        $payment = $supplierPayment->load([
            'supplier',
            'allocations.supplierInvoice',
            'creator',
            'updater',
            'poster',
            'voider',
        ]);

        return view('supplier-payments.show', compact('payment'));
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Draft Payment
    |--------------------------------------------------------------------------
    */

    public function edit(SupplierPayment $supplierPayment): View
    {
        abort_unless($supplierPayment->isDraft(), 403);

        $supplierPayment->load([
            'supplier',
            'allocations.supplierInvoice',
        ]);

        return view('supplier-payments.edit', array_merge(
            ['payment' => $supplierPayment],
            $this->formData()
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Payment
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        SupplierPayment $supplierPayment
    ): RedirectResponse {
        $data = $this->validatePayment($request);

        $payment = $this->paymentService->updateDraft(
            $supplierPayment,
            $data,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-payments.show', $payment)
            ->with('success', 'Supplier payment updated successfully.');
    }

    /*
    |--------------------------------------------------------------------------
    | Post Payment
    |--------------------------------------------------------------------------
    */

    public function post(
        Request $request,
        SupplierPayment $supplierPayment
    ): RedirectResponse {
        $payment = $this->paymentService->post(
            $supplierPayment,
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-payments.show', $payment)
            ->with('success', 'Supplier payment posted successfully. Invoice balances have been updated.');
    }

    /*
    |--------------------------------------------------------------------------
    | Void Payment
    |--------------------------------------------------------------------------
    */

    public function void(
        Request $request,
        SupplierPayment $supplierPayment
    ): RedirectResponse {
        $validated = $request->validate([
            'void_reason' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
        ]);

        $payment = $this->paymentService->void(
            $supplierPayment,
            $validated['void_reason'],
            (int) $request->user()->id
        );

        return redirect()
            ->route('supplier-payments.show', $payment)
            ->with('success', 'Supplier payment voided successfully. Invoice balances have been restored.');
    }

    /*
    |--------------------------------------------------------------------------
    | Form Data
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
            ]);

        $invoices = SupplierInvoice::query()
            ->with('supplier:id,code,name')
            ->where('status', 'approved')
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->orderBy('invoice_date')
            ->get([
                'id',
                'invoice_number',
                'supplier_id',
                'supplier_invoice_number',
                'invoice_date',
                'due_date',
                'currency',
                'grand_total',
                'paid_amount',
                'balance_due',
                'payment_status',
            ]);

        return [
            'suppliers' => $suppliers,
            'invoices' => $invoices,
            'paymentMethods' => SupplierPaymentService::PAYMENT_METHODS,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Validation
    |--------------------------------------------------------------------------
    */

    protected function validatePayment(Request $request): array
    {
        return $request->validate([
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('suppliers', 'id')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],

            'payment_date' => [
                'required',
                'date',
            ],

            'payment_method' => [
                'required',
                Rule::in(SupplierPaymentService::PAYMENT_METHODS),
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

            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999',
            ],

            'payment_reference' => [
                'nullable',
                'string',
                'max:150',
            ],

            'bank_name' => [
                'nullable',
                'string',
                'max:150',
            ],

            'bank_account_reference' => [
                'nullable',
                'string',
                'max:150',
            ],

            'cheque_number' => [
                'nullable',
                'string',
                'max:100',
            ],

            'cheque_date' => [
                'nullable',
                'date',
            ],

            'mpesa_transaction_code' => [
                'nullable',
                'string',
                'max:100',
            ],

            'card_reference' => [
                'nullable',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:255',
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

            'allocations' => [
                'sometimes',
                'array',
            ],

            'allocations.*.supplier_invoice_id' => [
                'required_with:allocations',
                'integer',
                'exists:supplier_invoices,id',
            ],

            'allocations.*.allocated_amount' => [
                'required_with:allocations',
                'numeric',
                'gt:0',
                'max:9999999999999',
            ],

            'allocations.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);
    }
}
