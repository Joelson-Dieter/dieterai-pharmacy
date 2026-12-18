<?php

namespace App\Http\Controllers;

use App\Models\InventoryBatch;
use App\Models\PosSale;
use App\Models\PosSaleItem;
use App\Models\PosSession;
use App\Services\PosSaleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class PosSaleController extends Controller
{
    public function __construct(
        protected PosSaleService $saleService
    ) {
    }

    /**
     * Display the operator's POS sales.
     */
    public function index(Request $request): View
    {
        $query = PosSale::query()
            ->with([
                'session.register',
                'customer',
                'creator',
                'items.medicine',
            ])
            ->whereHas('session', function ($sessionQuery) {
                $sessionQuery->where('opened_by', auth()->id());
            });

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $term = "%{$search}%";

            $query->where(function ($saleQuery) use ($term) {
                $saleQuery
                    ->where('sale_number', 'like', $term)
                    ->orWhereHas('customer', function ($customerQuery) use ($term) {
                        $customerQuery->where(function ($nameQuery) use ($term) {
                            $nameQuery
                                ->where('first_name', 'like', $term)
                                ->orWhere('middle_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhere('code', 'like', $term)
                                ->orWhere('phone', 'like', $term);
                        });
                    })
                    ->orWhereHas('items', function ($itemQuery) use ($term) {
                        $itemQuery->where('medicine_name', 'like', $term);
                    });
            });
        }

        if ($request->filled('status')) {
            $status = $request->input('status');

            if ($status === 'credit') {
                $query->where(function ($saleQuery) {
                    $saleQuery
                        ->where('sale_status', 'credit')
                        ->orWhere(function ($legacyQuery) {
                            $legacyQuery
                                ->where('sale_status', 'completed')
                                ->where('balance_due', '>', 0);
                        });
                });
            } elseif ($status === 'completed') {
                $query->where('sale_status', 'completed')
                    ->where('balance_due', '<=', 0);
            } else {
                $query->where('sale_status', $status);
            }
        }

        if ($request->filled('payment_status')) {
            $query->where(
                'payment_status',
                $request->input('payment_status')
            );
        }

        $sales = $query
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $summaryQuery = PosSale::query()
            ->whereHas('session', function ($sessionQuery) {
                $sessionQuery->where('opened_by', auth()->id());
            });

        $totalSales = (clone $summaryQuery)->count();

        $draftSales = (clone $summaryQuery)
            ->where('sale_status', 'draft')
            ->count();

        $completedSales = (clone $summaryQuery)
            ->where('sale_status', 'completed')
            ->where('balance_due', '<=', 0)
            ->count();

        $creditSales = (clone $summaryQuery)
            ->where(function ($saleQuery) {
                $saleQuery
                    ->where('sale_status', 'credit')
                    ->orWhere(function ($legacyQuery) {
                        $legacyQuery
                            ->where('sale_status', 'completed')
                            ->where('balance_due', '>', 0);
                    });
            })
            ->count();

        $outstandingCredit = (clone $summaryQuery)
            ->whereIn('sale_status', ['credit', 'completed'])
            ->where('balance_due', '>', 0)
            ->sum('balance_due');

        $todaySales = (clone $summaryQuery)
            ->where('sale_status', 'completed')
            ->where('balance_due', '<=', 0)
            ->whereDate('sold_at', today())
            ->sum('total_amount');

        return view('pos.sales.index', compact(
            'sales',
            'totalSales',
            'draftSales',
            'completedSales',
            'creditSales',
            'outstandingCredit',
            'todaySales'
        ));
    }

    /**
     * Automatically start or resume the operator's POS checkout.
     */
    public function create(): RedirectResponse
    {
        $userId = (int) auth()->id();

        $session = $this->saleService->getOrCreateOperatorSession(
            userId: $userId
        );

        $sale = PosSale::query()
            ->where('pos_session_id', $session->id)
            ->where('created_by', $userId)
            ->where('sale_status', 'draft')
            ->latest('id')
            ->first();

        if (!$sale) {
            $sale = $this->saleService->createDraft(
                sessionId: $session->id,
                userId: $userId
            );
        }

        return redirect()->route('pos.sales.show', $sale);
    }

    /**
     * Search eligible medicines and available inventory batches.
     */
    public function searchMedicines(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        $search = trim($validated['q']);

        if (mb_strlen($search) < 2) {
            return response()->json([
                'success' => true,
                'query' => $search,
                'count' => 0,
                'data' => [],
            ]);
        }

        $term = "%{$search}%";

        $batches = InventoryBatch::query()
            ->available()
            ->where(function ($batchQuery) use ($term) {
                $batchQuery
                    ->whereHas('medicine', function ($medicineQuery) use ($term) {
                        $medicineQuery
                            ->where('is_active', true)
                            ->where('prescription_required', false)
                            ->where('is_controlled', false)
                            ->where(function ($query) use ($term) {
                                $query
                                    ->where('medicine_code', 'like', $term)
                                    ->orWhere('name', 'like', $term)
                                    ->orWhere('generic_name', 'like', $term)
                                    ->orWhere('brand_name', 'like', $term)
                                    ->orWhere('barcode', 'like', $term)
                                    ->orWhere('strength', 'like', $term);
                            });
                    })
                    ->orWhere(function ($query) use ($term) {
                        $query
                            ->where('barcode', 'like', $term)
                            ->whereHas('medicine', function ($medicineQuery) {
                                $medicineQuery
                                    ->where('is_active', true)
                                    ->where('prescription_required', false)
                                    ->where('is_controlled', false);
                            });
                    });
            })
            ->with([
                'medicine:id,medicine_code,name,generic_name,brand_name,barcode,strength,dosage_form,minimum_selling_price,prescription_required,is_controlled,is_active',
            ])
            ->orderBy('expiry_date')
            ->orderBy('received_date')
            ->orderBy('id')
            ->limit(30)
            ->get();

        $results = $batches
            ->filter(fn ($batch) => $batch->medicine !== null)
            ->map(function ($batch) {
                $medicine = $batch->medicine;

                $sellingPrice = round((float) $batch->selling_price, 2);

                $minimumPrice = round(
                    (float) ($medicine->minimum_selling_price ?? 0),
                    2
                );

                $availableQuantity = round(
                    (float) $batch->available_quantity,
                    3
                );

                $priceValid = $sellingPrice > 0
                    && $sellingPrice >= $minimumPrice;

                $canSell = $priceValid
                    && $availableQuantity > 0
                    && $batch->status === 'active'
                    && $batch->expiry_date
                    && !$batch->expiry_date->lt(today());

                return [
                    'batch_id' => $batch->id,
                    'medicine_id' => $medicine->id,
                    'medicine_code' => $medicine->medicine_code,
                    'medicine_name' => $medicine->name,
                    'generic_name' => $medicine->generic_name,
                    'brand_name' => $medicine->brand_name,
                    'strength' => $medicine->strength,
                    'dosage_form' => $medicine->dosage_form,
                    'barcode' => $batch->barcode ?: $medicine->barcode,
                    'batch_number' => $batch->batch_number,
                    'expiry_date' => $batch->expiry_date
                        ? $batch->expiry_date->format('Y-m-d')
                        : null,
                    'available_quantity' => $availableQuantity,
                    'selling_price' => $sellingPrice,
                    'minimum_selling_price' => $minimumPrice,
                    'price_valid' => $priceValid,
                    'can_sell' => $canSell,
                    'price_issue' => $priceValid
                        ? null
                        : 'The batch selling price is below the medicine minimum selling price or is zero.',
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'query' => $search,
            'count' => $results->count(),
            'data' => $results,
        ]);
    }

    /**
     * Create a draft sale under a selected operating session.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'pos_session_id' => [
                'required',
                'integer',
                'exists:pos_sessions,id',
            ],
            'customer_id' => [
                'nullable',
                'integer',
                'exists:patients_customers,id',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $session = PosSession::query()
            ->whereKey($validated['pos_session_id'])
            ->where('opened_by', auth()->id())
            ->where('status', 'open')
            ->firstOrFail();

        $sale = $this->saleService->createDraft(
            sessionId: $session->id,
            userId: (int) auth()->id(),
            customerId: $validated['customer_id'] ?? null,
            notes: $validated['notes'] ?? null
        );

        return redirect()
            ->route('pos.sales.show', $sale)
            ->with('success', 'Draft sale created successfully.');
    }

    /**
     * Display a sale and its items, batches, allocations and payments.
     */
    public function show(PosSale $sale): View
    {
        $this->ensureOperatorOwnsSale($sale);

        $sale->load([
            'session.register',
            'session.opener',
            'customer',
            'items.medicine',
            'items.inventoryBatch',
            'items.batchAllocations.inventoryBatch',
            'payments.receiver',
            'auditLogs.performer',
            'creator',
            'completer',
        ]);

        $customers = DB::table('patients_customers')
            ->where('is_customer', true)
            ->where('is_active', true)
            ->whereNull('deleted_at')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        return view('pos.sales.show', compact('sale', 'customers'));
    }

    /**
     * Update customer and notes on a draft sale.
     */
    public function updateDetails(
        Request $request,
        PosSale $sale
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        $validated = $request->validate([
            'customer_id' => [
                'nullable',
                'integer',
                'exists:patients_customers,id',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $this->saleService->updateSaleDetails(
            saleId: $sale->id,
            userId: (int) auth()->id(),
            customerId: $validated['customer_id'] ?? null,
            notes: $validated['notes'] ?? null
        );

        return redirect()
            ->route('pos.sales.show', $sale)
            ->with('success', 'Sale details updated successfully.');
    }

    /**
     * Add a medicine to a draft sale.
     */
    public function addItem(
        Request $request,
        PosSale $sale
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        $validated = $request->validate([
            'medicine_id' => [
                'required',
                'integer',
                'exists:medicines,id',
            ],
            'batch_id' => [
                'required',
                'integer',
                'exists:inventory_batches,id',
            ],
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
            'discount_amount' => [
                'nullable',
                'numeric',
                'min:0',
                'max:999999999',
            ],
            'tax_rate' => [
                'nullable',
                'numeric',
                'min:0',
                'max:100',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $this->saleService->addItem(
            saleId: $sale->id,
            medicineId: (int) $validated['medicine_id'],
            quantity: (float) $validated['quantity'],
            unitPrice: 0,
            userId: (int) auth()->id(),
            discountAmount: (float) ($validated['discount_amount'] ?? 0),
            taxRate: (float) ($validated['tax_rate'] ?? 0),
            notes: $validated['notes'] ?? null,
            batchId: (int) $validated['batch_id']
        );

        return redirect()
            ->route('pos.sales.show', $sale)
            ->with('success', 'Medicine added to the sale.');
    }

    /**
     * Update the quantity of an item already in the cart.
     */
    public function updateItem(
        Request $request,
        PosSale $sale,
        PosSaleItem $item
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        abort_unless(
            (int) $item->pos_sale_id === (int) $sale->id,
            404
        );

        $validated = $request->validate([
            'quantity' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
        ]);

        $this->saleService->updateItemQuantity(
            saleId: $sale->id,
            itemId: $item->id,
            quantity: (float) $validated['quantity'],
            userId: (int) auth()->id()
        );

        return redirect()
            ->route('pos.sales.show', $sale)
            ->with('success', 'Medicine quantity updated.');
    }

    /**
     * Remove an item from a draft sale.
     */
    public function removeItem(
        PosSale $sale,
        PosSaleItem $item
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        abort_unless(
            (int) $item->pos_sale_id === (int) $sale->id,
            404
        );

        $this->saleService->removeItem(
            saleId: $sale->id,
            itemId: $item->id,
            userId: (int) auth()->id()
        );

        return redirect()
            ->route('pos.sales.show', $sale)
            ->with('success', 'Medicine removed from the sale.');
    }

    /*
    |--------------------------------------------------------------------------
    | M-Pesa STK Push
    |--------------------------------------------------------------------------
    */

    /**
     * Initiate an STK Push for a draft sale or outstanding credit sale.
     *
     * This only creates a pending payment request. It does not complete
     * the sale or deduct stock.
     */
    public function initiateMpesaPayment(
        Request $request,
        PosSale $sale
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        $validated = $request->validate([
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
            'phone_number' => [
                'required',
                'string',
                'max:20',
            ],
        ]);

        $this->saleService->initiateMpesaPayment(
            saleId: (int) $sale->id,
            phoneNumber: trim($validated['phone_number']),
            amount: (float) $validated['amount'],
            userId: (int) auth()->id()
        );

        return redirect()
            ->route('pos.sales.show', $sale)
            ->with(
                'success',
                'M-Pesa STK Push initiated. Ask the customer to enter their M-Pesa PIN. The payment will only be recorded after Safaricom confirms it.'
            );
    }

    /**
     * Receive the Safaricom STK Push callback.
     *
     * This route must be public and excluded from web CSRF validation.
     */
    public function mpesaStkCallback(Request $request): JsonResponse
    {
        $callback = data_get($request->all(), 'Body.stkCallback');

        if (!is_array($callback)) {
            Log::warning('Invalid M-Pesa STK callback received.');

            return response()->json([
                'ResultCode' => 1,
                'ResultDesc' => 'Invalid callback payload.',
            ], 400);
        }

        try {
            $result = $this->saleService->processMpesaStkCallback($callback);

            if (empty($result['success'])) {
                Log::warning('M-Pesa callback was not successfully processed.', [
                    'checkout_request_id' => $callback['CheckoutRequestID'] ?? null,
                    'message' => $result['message'] ?? 'Unknown processing result.',
                ]);

                return response()->json([
                    'ResultCode' => 1,
                    'ResultDesc' => $result['message']
                        ?? 'Payment callback could not be processed.',
                ], 500);
            }

            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback processed successfully.',
            ]);
        } catch (Throwable $exception) {
            Log::error('M-Pesa STK callback processing failed.', [
                'checkout_request_id' => $callback['CheckoutRequestID'] ?? null,
                'merchant_request_id' => $callback['MerchantRequestID'] ?? null,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'ResultCode' => 1,
                'ResultDesc' => 'Callback processing failed.',
            ], 500);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Complete Sale
    |--------------------------------------------------------------------------
    */

    /**
     * Complete a draft sale using payments already received.
     *
     * M-Pesa is excluded here. M-Pesa payments must be confirmed through
     * the STK callback before they are recorded.
     *
     * Empty payment rows represent a credit sale.
     */
    public function complete(
        Request $request,
        PosSale $sale
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        $payments = $request->input('payments', []);

        if (is_array($payments)) {
            $payments = array_values(array_filter(
                $payments,
                function ($payment) {
                    if (!is_array($payment)) {
                        return true;
                    }

                    $method = trim((string) ($payment['method'] ?? ''));
                    $amount = $payment['amount'] ?? null;
                    $reference = trim((string) ($payment['reference'] ?? ''));
                    $notes = trim((string) ($payment['notes'] ?? ''));

                    $hasAmount = $amount !== null
                        && trim((string) $amount) !== '';

                    return $method !== ''
                        || $hasAmount
                        || $reference !== ''
                        || $notes !== '';
                }
            ));
        }

        $request->merge([
            'payments' => $payments,
        ]);

        $validated = $request->validate([
            'payments' => [
                'sometimes',
                'nullable',
                'array',
            ],
            'payments.*' => [
                'required',
                'array',
            ],
            'payments.*.method' => [
                'required',
                'in:cash,card,bank_transfer,other',
            ],
            'payments.*.amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
            'payments.*.reference' => [
                'nullable',
                'string',
                'max:150',
            ],
            'payments.*.notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $completedSale = $this->saleService->completeSale(
            saleId: $sale->id,
            payments: $validated['payments'] ?? [],
            userId: (int) auth()->id()
        );

        return redirect()
            ->route('pos.sales.show', $completedSale)
            ->with(
                'success',
                (float) $completedSale->balance_due > 0
                    ? 'Credit sale recorded successfully. An outstanding balance remains.'
                    : 'Sale completed successfully.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Additional Customer Payments
    |--------------------------------------------------------------------------
    */

    /**
     * Record an additional payment against an outstanding sale.
     *
     * M-Pesa is excluded because it must use STK Push.
     */
    public function recordPayment(
        Request $request,
        PosSale $sale
    ): RedirectResponse {
        $this->ensureOperatorOwnsSale($sale);

        $validated = $request->validate([
            'method' => [
                'required',
                'in:cash,card,bank_transfer,other',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:999999999',
            ],
            'reference' => [
                'nullable',
                'string',
                'max:150',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ]);

        $updatedSale = $this->saleService->recordAdditionalPayment(
            saleId: $sale->id,
            payment: [
                'method' => $validated['method'],
                'amount' => (float) $validated['amount'],
                'reference' => $validated['reference'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ],
            userId: (int) auth()->id()
        );

        return redirect()
            ->route('pos.sales.show', $updatedSale)
            ->with(
                'success',
                (float) $updatedSale->balance_due > 0
                    ? 'Payment recorded successfully. An outstanding balance remains.'
                    : 'Payment recorded successfully. The sale is now fully paid.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Operator Authorization
    |--------------------------------------------------------------------------
    */

    /**
     * Ensure the current operator owns the session associated with the sale.
     */
    protected function ensureOperatorOwnsSale(PosSale $sale): void
    {
        $ownsSale = PosSession::query()
            ->whereKey($sale->pos_session_id)
            ->where('opened_by', auth()->id())
            ->exists();

        abort_unless(
            $ownsSale,
            403,
            'You are not authorized to access this sale.'
        );
    }
}
