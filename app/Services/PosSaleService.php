<?php

namespace App\Services;

use App\Models\Account;
use App\Models\InventoryBatch;
use App\Models\Medicine;
use App\Models\PosSale;
use App\Models\PosSaleAuditLog;
use App\Models\PosSaleBatchAllocation;
use App\Models\PosSaleItem;
use App\Models\PosSalePayment;
use App\Models\PosSession;
use App\Models\PosRegister;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use App\Models\MpesaC2bTransaction;

class PosSaleService
{
    protected const ACCOUNT_CASH = '1110';
    protected const ACCOUNT_BANK = '1120';
    protected const ACCOUNT_MPESA = '1130';
    protected const ACCOUNT_RECEIVABLE = '1140';
    protected const ACCOUNT_INVENTORY = '1150';
    protected const ACCOUNT_SALES_REVENUE = '4110';
    protected const ACCOUNT_COGS = '5110';
    protected const ACCOUNT_VAT_OUTPUT = '2130';

    protected const PAYMENT_ACCOUNTS = [
        'cash' => self::ACCOUNT_CASH,
        'mpesa' => self::ACCOUNT_MPESA,
        'card' => self::ACCOUNT_BANK,
        'bank_transfer' => self::ACCOUNT_BANK,
    ];

    public function __construct(
        protected AccountingService $accountingService,
        protected MpesaService $mpesaService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | POS Session
    |--------------------------------------------------------------------------
    */

    public function getOrCreateOperatorSession(int $userId): PosSession
    {
        return DB::transaction(function () use ($userId) {
            $register = PosRegister::query()
                ->where('is_active', true)
                ->orderBy('id')
                ->lockForUpdate()
                ->first();

            if (!$register) {
                throw ValidationException::withMessages([
                    'session' => 'There is no active POS register. Please contact the administrator.',
                ]);
            }

            $session = PosSession::query()
                ->where('pos_register_id', $register->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();

            if ($session) {
                if ((int) $session->opened_by !== $userId) {
                    throw ValidationException::withMessages([
                        'session' => 'The POS register already has an open session assigned to another operator.',
                    ]);
                }

                return $session;
            }

            return PosSession::create([
                'pos_register_id' => $register->id,
                'status' => 'open',
                'opening_float' => 0,
                'opened_at' => now(),
                'opened_by' => $userId,
                'opening_notes' => 'Automatically managed POS session.',
                'cash_sales_total' => 0,
                'cash_refunds_total' => 0,
                'cash_in_total' => 0,
                'cash_out_total' => 0,
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Draft Sale
    |--------------------------------------------------------------------------
    */

    public function createDraft(
        int $sessionId,
        int $userId,
        ?int $customerId = null,
        ?string $notes = null
    ): PosSale {
        return DB::transaction(function () use (
            $sessionId,
            $userId,
            $customerId,
            $notes
        ) {
            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sessionId);

            $this->ensureSessionIsAvailable($session, $userId);

            $sale = PosSale::create([
                'pos_session_id' => $session->id,
                'customer_id' => $customerId,
                'sale_status' => 'draft',
                'subtotal' => 0,
                'discount_amount' => 0,
                'tax_amount' => 0,
                'total_amount' => 0,
                'amount_paid' => 0,
                'balance_due' => 0,
                'payment_status' => 'unpaid',
                'notes' => $notes,
                'created_by' => $userId,
            ]);

            $this->recordAudit(
                $sale,
                'sale_created',
                'A new draft POS sale was created.',
                $userId
            );

            return $sale->load(['session', 'customer', 'items']);
        }, 3);
    }

    public function updateSaleDetails(
        int $saleId,
        int $userId,
        ?int $customerId = null,
        ?string $notes = null
    ): PosSale {
        return DB::transaction(function () use (
            $saleId,
            $userId,
            $customerId,
            $notes
        ) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            $this->ensureDraftSale($sale);

            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sale->pos_session_id);

            $this->ensureSessionIsAvailable($session, $userId);

            $sale->update([
                'customer_id' => $customerId,
                'notes' => $notes,
            ]);

            $this->recordAudit(
                $sale,
                'sale_details_updated',
                'Customer or sale notes were updated.',
                $userId,
                ['customer_id' => $customerId]
            );

            return $sale->fresh(['customer', 'items']);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Sale Items
    |--------------------------------------------------------------------------
    */

    public function addItem(
        int $saleId,
        int $medicineId,
        float $quantity,
        float $unitPrice,
        int $userId,
        float $discountAmount = 0,
        float $taxRate = 0,
        ?string $notes = null,
        ?int $batchId = null
    ): PosSaleItem {
        return DB::transaction(function () use (
            $saleId,
            $medicineId,
            $quantity,
            $userId,
            $discountAmount,
            $taxRate,
            $notes,
            $batchId
        ) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            $this->ensureDraftSale($sale);

            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sale->pos_session_id);

            $this->ensureSessionIsAvailable($session, $userId);
            $this->validateQuantity($quantity);

            if ($discountAmount < 0 || $taxRate < 0 || $taxRate > 100) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'Discount cannot be negative and tax rate must be between 0 and 100.',
                ]);
            }

            $medicine = Medicine::query()
                ->lockForUpdate()
                ->findOrFail($medicineId);

            $this->ensureMedicineCanBeSold($medicine);

            $batchQuery = InventoryBatch::query()
                ->where('medicine_id', $medicine->id)
                ->where('status', 'active')
                ->whereDate('expiry_date', '>=', today())
                ->where('available_quantity', '>', 0);

            if ($batchId !== null) {
                $batchQuery->whereKey($batchId);
            } else {
                $batchQuery
                    ->orderBy('expiry_date')
                    ->orderBy('received_date')
                    ->orderBy('id');
            }

            $batch = $batchQuery->lockForUpdate()->first();

            if (!$batch) {
                throw ValidationException::withMessages([
                    'stock' => $batchId
                        ? 'The selected batch is unavailable, expired or does not belong to this medicine.'
                        : 'No available, unexpired stock exists for ' . $medicine->name . '.',
                ]);
            }

            $availableQuantity = round((float) $batch->available_quantity, 3);

            $alreadyInCart = (float) PosSaleItem::query()
                ->where('pos_sale_id', $sale->id)
                ->where('inventory_batch_id', $batch->id)
                ->sum('quantity');

            $remainingQuantity = round(
                $availableQuantity - $alreadyInCart,
                3
            );

            if ($quantity > $remainingQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'Insufficient available stock for %s. Available for this cart: %s.',
                        $medicine->name,
                        number_format(max(0, $remainingQuantity), 3)
                    ),
                ]);
            }

            $unitPrice = round((float) $batch->selling_price, 2);
            $this->validateSellingPrice($medicine, $unitPrice);

            $unitCost = round((float) $batch->purchase_price, 2);
            $lineSubtotal = round($quantity * $unitPrice, 2);

            if ($discountAmount > $lineSubtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => 'The discount cannot exceed the line subtotal.',
                ]);
            }

            $taxableAmount = round($lineSubtotal - $discountAmount, 2);
            $taxAmount = round($taxableAmount * ($taxRate / 100), 2);
            $lineTotal = round($taxableAmount + $taxAmount, 2);

            $item = PosSaleItem::create([
                'pos_sale_id' => $sale->id,
                'medicine_id' => $medicine->id,
                'inventory_batch_id' => $batch->id,
                'medicine_name' => $medicine->name,
                'medicine_code' => $medicine->medicine_code,
                'barcode' => $batch->barcode ?: $medicine->barcode,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'unit_cost' => $unitCost,
                'discount_amount' => $discountAmount,
                'tax_rate' => $taxRate,
                'tax_amount' => $taxAmount,
                'line_subtotal' => $lineSubtotal,
                'line_total' => $lineTotal,
                'notes' => $notes,
            ]);

            $this->recalculateSale($sale);

            $this->recordAudit(
                $sale,
                'item_added',
                sprintf(
                    '%s added to the sale. Quantity: %s. Batch: %s. Selling price: KSh %s.',
                    $medicine->name,
                    number_format($quantity, 3),
                    $batch->batch_number ?: $batch->batch_code,
                    number_format($unitPrice, 2)
                ),
                $userId,
                [
                    'medicine_id' => $medicine->id,
                    'inventory_batch_id' => $batch->id,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'unit_cost' => $unitCost,
                ]
            );

            return $item->load(['medicine', 'inventoryBatch']);
        }, 3);
    }

    public function updateItemQuantity(
        int $saleId,
        int $itemId,
        float $quantity,
        int $userId
    ): PosSaleItem {
        return DB::transaction(function () use (
            $saleId,
            $itemId,
            $quantity,
            $userId
        ) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            $this->ensureDraftSale($sale);

            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sale->pos_session_id);

            $this->ensureSessionIsAvailable($session, $userId);
            $this->validateQuantity($quantity);

            $item = PosSaleItem::query()
                ->where('pos_sale_id', $sale->id)
                ->lockForUpdate()
                ->findOrFail($itemId);

            if (!$item->inventory_batch_id) {
                throw ValidationException::withMessages([
                    'stock' => 'This cart item has no assigned batch. Remove it and add it again.',
                ]);
            }

            $batch = InventoryBatch::query()
                ->lockForUpdate()
                ->find($item->inventory_batch_id);

            $this->ensureBatchIsEligible($batch, (int) $item->medicine_id);

            $otherCartQuantity = (float) PosSaleItem::query()
                ->where('pos_sale_id', $sale->id)
                ->where('inventory_batch_id', $batch->id)
                ->where('id', '!=', $item->id)
                ->sum('quantity');

            $availableQuantity = round(
                (float) $batch->available_quantity - $otherCartQuantity,
                3
            );

            if ($quantity > $availableQuantity) {
                throw ValidationException::withMessages([
                    'quantity' => sprintf(
                        'The requested quantity exceeds available stock. Available: %s.',
                        number_format(max(0, $availableQuantity), 3)
                    ),
                ]);
            }

            $unitPrice = round((float) $item->unit_price, 2);
            $lineSubtotal = round($quantity * $unitPrice, 2);
            $discount = round((float) $item->discount_amount, 2);

            if ($discount > $lineSubtotal) {
                throw ValidationException::withMessages([
                    'quantity' => 'The new quantity is too low for the existing discount. Reduce the discount first.',
                ]);
            }

            $taxableAmount = round($lineSubtotal - $discount, 2);
            $taxAmount = round(
                $taxableAmount * ((float) $item->tax_rate / 100),
                2
            );

            $item->update([
                'quantity' => $quantity,
                'line_subtotal' => $lineSubtotal,
                'tax_amount' => $taxAmount,
                'line_total' => round($taxableAmount + $taxAmount, 2),
            ]);

            $this->recalculateSale($sale);

            $this->recordAudit(
                $sale,
                'item_quantity_updated',
                sprintf(
                    'Quantity updated for %s to %s.',
                    $item->medicine_name,
                    number_format($quantity, 3)
                ),
                $userId,
                [
                    'sale_item_id' => $item->id,
                    'quantity' => $quantity,
                ]
            );

            return $item->fresh(['medicine', 'inventoryBatch']);
        }, 3);
    }

    public function removeItem(
        int $saleId,
        int $itemId,
        int $userId
    ): void {
        DB::transaction(function () use ($saleId, $itemId, $userId) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            $this->ensureDraftSale($sale);

            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sale->pos_session_id);

            $this->ensureSessionIsAvailable($session, $userId);

            $item = PosSaleItem::query()
                ->where('pos_sale_id', $sale->id)
                ->lockForUpdate()
                ->findOrFail($itemId);

            $medicineName = $item->medicine_name;
            $item->delete();

            $this->recalculateSale($sale);

            $this->recordAudit(
                $sale,
                'item_removed',
                $medicineName . ' was removed from the draft sale.',
                $userId,
                [
                    'sale_item_id' => $itemId,
                    'medicine_name' => $medicineName,
                ]
            );
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | M-Pesa STK Push
    |--------------------------------------------------------------------------
    */

    /**
     * Initiate an STK Push for either a draft sale or an existing credit sale.
     *
     * This method only creates a pending payment and sends the STK request.
     * It does not deduct stock, complete the sale or post accounting entries.
     */
    public function initiateMpesaPayment(
        int $saleId,
        string $phoneNumber,
        float $amount,
        int $userId
    ): PosSalePayment {

        // Daraja STK Push accepts whole Kenya shillings.
        if (abs($amount - round($amount)) > 0.009) {
            throw ValidationException::withMessages([
                'amount' => 'M-Pesa STK Push requires a whole Kenya shilling amount. Adjust the payment amount before proceeding.',
            ]);
        }

        $payment = DB::transaction(function () use (
            $saleId,
            $phoneNumber,
            $amount,
            $userId
        ) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            if ($sale->sale_status === 'draft') {
                $this->ensureDraftSale($sale);

                $session = PosSession::query()
                    ->lockForUpdate()
                    ->findOrFail($sale->pos_session_id);

                $this->ensureSessionIsAvailable($session, $userId);

                $this->recalculateSale($sale);
                $sale->refresh();

                if ((float) $sale->total_amount <= 0) {
                    throw ValidationException::withMessages([
                        'sale' => 'Add medicines to the sale before requesting payment.',
                    ]);
                }

                if ($amount > (float) $sale->total_amount) {
                    throw ValidationException::withMessages([
                        'amount' => 'The M-Pesa amount cannot exceed the sale total.',
                    ]);
                }

                $remaining = round(
                    (float) $sale->total_amount - $amount,
                    2
                );

                if ($remaining > 0) {
                    if (!$sale->customer_id) {
                        throw ValidationException::withMessages([
                            'customer_id' => 'Select a customer before requesting a partial payment that will leave an outstanding balance.',
                        ]);
                    }

                    $this->validateCustomerCredit(
                        (int) $sale->customer_id,
                        $remaining
                    );
                }
            } elseif (in_array($sale->sale_status, ['credit', 'completed'], true)) {
                $outstanding = round((float) $sale->balance_due, 2);

                if ($outstanding <= 0) {
                    throw ValidationException::withMessages([
                        'sale' => 'This sale has no outstanding balance.',
                    ]);
                }

                if ($amount > $outstanding) {
                    throw ValidationException::withMessages([
                        'amount' => 'The M-Pesa amount cannot exceed the outstanding customer balance.',
                    ]);
                }

                // Ensure the operator has an active receiving session.
                $this->getOrCreateOperatorSession($userId);
            } else {
                throw ValidationException::withMessages([
                    'sale' => 'This sale cannot receive an M-Pesa payment in its current status.',
                ]);
            }

            // Prevent multiple unresolved STK requests for the same sale.
            $existingPending = PosSalePayment::query()
                ->where('pos_sale_id', $sale->id)
                ->where('payment_method', 'mpesa')
                ->where('payment_status', 'pending')
                ->lockForUpdate()
                ->exists();

            if ($existingPending) {
                throw ValidationException::withMessages([
                    'payment' => 'There is already a pending M-Pesa request for this sale. Wait for its result before initiating another request.',
                ]);
            }

            $payment = PosSalePayment::create([
                'pos_sale_id' => $sale->id,
                'payment_method' => 'mpesa',
                'payment_status' => 'pending',
                'amount' => $amount,
                'transaction_reference' => null,
                'provider_reference' => null,
                'payer_reference' => $phoneNumber,
                'paid_at' => null,
                'notes' => 'M-Pesa STK Push initiated. Awaiting Safaricom confirmation.',
                'received_by' => $userId,
            ]);

            $this->recordAudit(
                $sale,
                'mpesa_stk_initiated',
                'An M-Pesa STK Push request was initiated. Payment is pending Safaricom confirmation.',
                $userId,
                [
                    'payment_id' => $payment->id,
                    'amount' => $amount,
                    'phone_number' => $phoneNumber,
                ]
            );

            return $payment;
        }, 3);

        /*
         * Make the gateway request outside the database transaction.
         * The pending payment already exists if the gateway call fails.
         */

        try {
            $response = $this->mpesaService->initiateStkPush(
                $phoneNumber,
                (int) round($amount),
                (string) config('services.mpesa.account_reference', 'DIETERAI'),
                (string) config('services.mpesa.transaction_description', 'Pharmacy Payment')
            );

            if (
                empty($response['success']) ||
                empty($response['checkout_request_id'])
            ) {
                throw new \RuntimeException(
                    $response['message'] ?? 'Safaricom did not return a valid STK Push request reference.'
                );
            }

            return DB::transaction(function () use ($payment, $response) {
                $lockedPayment = PosSalePayment::query()
                    ->lockForUpdate()
                    ->findOrFail($payment->id);

                if ($lockedPayment->payment_status !== 'pending') {
                    return $lockedPayment;
                }

                $lockedPayment->update([
                    'provider_reference' => $response['checkout_request_id'],
                    'notes' => 'STK Push sent successfully. Awaiting customer PIN entry and Safaricom confirmation.',
                ]);

                return $lockedPayment->fresh();
            }, 3);
        } catch (\Throwable $exception) {
            DB::transaction(function () use ($payment, $exception) {
                $lockedPayment = PosSalePayment::query()
                    ->lockForUpdate()
                    ->find($payment->id);

                if ($lockedPayment && $lockedPayment->payment_status === 'pending') {
                    $lockedPayment->update([
                        'payment_status' => 'failed',
                        'notes' => 'STK Push initiation failed: ' . Str::limit($exception->getMessage(), 400),
                    ]);

                    $sale = PosSale::find($lockedPayment->pos_sale_id);

                    if ($sale) {
                        $this->recordAudit(
                            $sale,
                            'mpesa_stk_initiation_failed',
                            'The M-Pesa STK Push request could not be initiated.',
                            (int) $lockedPayment->received_by,
                            [
                                'payment_id' => $lockedPayment->id,
                                'error' => Str::limit($exception->getMessage(), 300),
                            ]
                        );
                    }
                }
            }, 3);

            throw ValidationException::withMessages([
                'mpesa' => 'M-Pesa STK Push could not be initiated. Please check the M-Pesa configuration and try again.',
            ]);
        }
    }

    /**
     * Process a Safaricom STK callback.
     *
     * Pass the contents of Body.stkCallback to this method.
     * Successful payments are verified against the stored CheckoutRequestID,
     * amount and phone number, then queried against Safaricom before posting.
     */
    public function processMpesaStkCallback(array $stkCallback): array
    {
        $checkoutRequestId = trim(
            (string) ($stkCallback['CheckoutRequestID'] ?? '')
        );

        if ($checkoutRequestId === '') {
            return [
                'success' => false,
                'message' => 'Missing CheckoutRequestID.',
            ];
        }

        $payment = PosSalePayment::query()
            ->where('payment_method', 'mpesa')
            ->where('provider_reference', $checkoutRequestId)
            ->first();

        if (!$payment) {
            return [
                'success' => false,
                'message' => 'No matching pending M-Pesa payment was found.',
            ];
        }

        // Idempotency: do not post the same callback twice.
        if ($payment->payment_status === 'completed') {
            return [
                'success' => true,
                'duplicate' => true,
                'message' => 'This M-Pesa payment has already been processed.',
            ];
        }

        if ($payment->payment_status !== 'pending') {
            return [
                'success' => false,
                'message' => 'This M-Pesa payment is no longer pending.',
            ];
        }

        $resultCode = $stkCallback['ResultCode'] ?? null;

        if ($resultCode === null) {
            return [
                'success' => false,
                'message' => 'The callback does not contain a payment result.',
            ];
        }

        if ((string) $resultCode !== '0') {
            DB::transaction(function () use ($payment, $stkCallback) {
                $lockedPayment = PosSalePayment::query()
                    ->lockForUpdate()
                    ->find($payment->id);

                if (!$lockedPayment || $lockedPayment->payment_status !== 'pending') {
                    return;
                }

                $description = (string) (
                    $stkCallback['ResultDesc'] ?? 'M-Pesa payment was not completed.'
                );

                $lockedPayment->update([
                    'payment_status' => 'failed',
                    'notes' => Str::limit($description, 500),
                ]);

                $sale = PosSale::find($lockedPayment->pos_sale_id);

                if ($sale) {
                    $this->recordAudit(
                        $sale,
                        'mpesa_stk_failed',
                        'The customer M-Pesa payment was not completed.',
                        (int) $lockedPayment->received_by,
                        [
                            'payment_id' => $lockedPayment->id,
                            'checkout_request_id' => $lockedPayment->provider_reference,
                            'result_code' => $resultCode,
                            'result_description' => $description,
                        ]
                    );
                }
            }, 3);

            return [
                'success' => true,
                'payment_completed' => false,
                'message' => 'The M-Pesa payment was unsuccessful.',
            ];
        }

        /*
         * Verify callback metadata and query Safaricom before accepting it.
         */

        $verification = $this->mpesaService->verifySuccessfulStkCallback(
            $stkCallback,
            (float) $payment->amount,
            (string) $payment->payer_reference
        );

        if (empty($verification['verified'])) {
            return [
                'success' => false,
                'message' => 'M-Pesa callback verification was unsuccessful. The payment remains pending for reconciliation.',
            ];
        }

        return DB::transaction(function () use (
            $payment,
            $verification
        ) {
            $lockedPayment = PosSalePayment::query()
                ->lockForUpdate()
                ->findOrFail($payment->id);

            if ($lockedPayment->payment_status === 'completed') {
                return [
                    'success' => true,
                    'duplicate' => true,
                    'message' => 'This M-Pesa payment has already been processed.',
                ];
            }

            if ($lockedPayment->payment_status !== 'pending') {
                return [
                    'success' => false,
                    'message' => 'This M-Pesa payment is no longer pending.',
                ];
            }

            if (
                (string) $lockedPayment->provider_reference !==
                (string) $verification['checkout_request_id']
            ) {
                throw ValidationException::withMessages([
                    'mpesa' => 'The Safaricom CheckoutRequestID does not match the pending payment.',
                ]);
            }

            $receipt = trim((string) $verification['receipt_number']);

            if ($receipt === '') {
                throw ValidationException::withMessages([
                    'mpesa' => 'Safaricom did not return a valid M-Pesa receipt number.',
                ]);
            }

            /*
             * Refuse a receipt already used by another payment.
             * A dedicated database unique constraint should also be added.
             */

            $duplicateReceipt = PosSalePayment::query()
                ->where('payment_method', 'mpesa')
                ->where('transaction_reference', $receipt)
                ->where('id', '!=', $lockedPayment->id)
                ->exists();

            if ($duplicateReceipt) {
                throw ValidationException::withMessages([
                    'mpesa' => 'This M-Pesa receipt number has already been recorded against another payment.',
                ]);
            }

            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($lockedPayment->pos_sale_id);

            $userId = (int) $lockedPayment->received_by;

            if ($userId <= 0) {
                throw ValidationException::withMessages([
                    'mpesa' => 'The original operator for this M-Pesa request could not be identified.',
                ]);
            }

            /*
             * A draft sale is finalized through the existing sale completion
             * process. The existing pending payment row is reused.
             */

            if ($sale->sale_status === 'draft') {
                $this->completeSale(
                    (int) $sale->id,
                    [[
                        'method' => 'mpesa',
                        'amount' => (float) $lockedPayment->amount,
                        'reference' => $receipt,
                        'notes' => 'Confirmed by Safaricom STK Push callback.',
                    ]],
                    $userId,
                    (int) $lockedPayment->id
                );

                return [
                    'success' => true,
                    'payment_completed' => true,
                    'message' => 'M-Pesa payment verified and the sale completed successfully.',
                    'payment_id' => $lockedPayment->id,
                    'receipt_number' => $receipt,
                ];
            }

            /*
             * An already-finalized credit sale receives a collection journal.
             * Revenue and COGS are not recognized a second time.
             */

            if (!in_array($sale->sale_status, ['credit', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'sale' => 'The sale is not in a state that can receive this M-Pesa payment.',
                ]);
            }

            $amount = round((float) $lockedPayment->amount, 2);
            $balance = round((float) $sale->balance_due, 2);

            if ($balance <= 0 || $amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => 'The M-Pesa payment exceeds the current outstanding balance. Manual reconciliation is required.',
                ]);
            }

            $lockedPayment->update([
                'payment_status' => 'completed',
                'transaction_reference' => $receipt,
                'paid_at' => now(),
                'notes' => 'Payment verified by Safaricom STK Push callback.',
            ]);

            $newPaid = round(
                (float) $sale->amount_paid + $amount,
                2
            );

            $newBalance = round(
                max(0, (float) $sale->total_amount - $newPaid),
                2
            );

            $sale->update([
                'sale_status' => $newBalance <= 0 ? 'completed' : 'credit',
                'amount_paid' => $newPaid,
                'balance_due' => $newBalance,
                'payment_status' => $newBalance <= 0 ? 'paid' : 'partially_paid',
            ]);

            $this->recordAdditionalPaymentJournal(
                $sale,
                $lockedPayment
            );

            $this->recordAudit(
                $sale,
                'mpesa_payment_confirmed',
                'M-Pesa payment verified by Safaricom and allocated to the outstanding customer balance.',
                $userId,
                [
                    'payment_id' => $lockedPayment->id,
                    'receipt_number' => $receipt,
                    'amount_received' => $amount,
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                ]
            );

            return [
                'success' => true,
                'payment_completed' => true,
                'message' => 'M-Pesa payment verified and allocated successfully.',
                'payment_id' => $lockedPayment->id,
                'receipt_number' => $receipt,
            ];
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Complete Sale
    |--------------------------------------------------------------------------
    */

    /**
     * Finalize a sale and post its accounting journal.
     *
     * The optional existing M-Pesa payment ID is reserved for the verified
     * callback workflow. Normal controller requests must not supply it.
     */
    public function completeSale(
        int $saleId,
        array $payments,
        int $userId,
        ?int $existingMpesaPaymentId = null
    ): PosSale {
        return DB::transaction(function () use (
            $saleId,
            $payments,
            $userId,
            $existingMpesaPaymentId
        ) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            $this->ensureDraftSale($sale);

            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sale->pos_session_id);

            $this->ensureSessionIsAvailable($session, $userId);

            $items = PosSaleItem::query()
                ->where('pos_sale_id', $sale->id)
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'sale' => 'Add at least one medicine before completing the sale.',
                ]);
            }

            $this->recalculateSale($sale);
            $sale->refresh();

            $totalAmount = round((float) $sale->total_amount, 2);

            if ($totalAmount <= 0) {
                throw ValidationException::withMessages([
                    'sale' => 'The sale total must be greater than zero.',
                ]);
            }

            $validatedPayments = $this->validatePayments(
                $payments,
                $totalAmount,
                $existingMpesaPaymentId !== null
            );

            $paidTotal = round(
                array_sum(array_column($validatedPayments, 'amount')),
                2
            );

            $balanceDue = round(
                max(0, $totalAmount - $paidTotal),
                2
            );

            if ($balanceDue > 0) {
                if (!$sale->customer_id) {
                    throw ValidationException::withMessages([
                        'customer_id' => 'Select a customer before completing a sale with an outstanding balance.',
                    ]);
                }

                $this->validateCustomerCredit(
                    (int) $sale->customer_id,
                    $balanceDue
                );
            }

            // Deduct stock only now, after verified payment or normal completion.
            foreach ($items as $item) {
                $this->allocateItemStock($item, $sale, $userId);
            }

            $cashTotal = 0;

            foreach ($validatedPayments as $payment) {
                if (
                    $payment['method'] === 'mpesa' &&
                    $existingMpesaPaymentId !== null
                ) {
                    $pendingPayment = PosSalePayment::query()
                        ->where('pos_sale_id', $sale->id)
                        ->whereKey($existingMpesaPaymentId)
                        ->lockForUpdate()
                        ->firstOrFail();

                    if (
                        $pendingPayment->payment_method !== 'mpesa' ||
                        $pendingPayment->payment_status !== 'pending'
                    ) {
                        throw ValidationException::withMessages([
                            'mpesa' => 'The pending M-Pesa payment is no longer available for completion.',
                        ]);
                    }

                    $pendingPayment->update([
                        'payment_status' => 'completed',
                        'amount' => $payment['amount'],
                        'transaction_reference' => $payment['reference'],
                        'paid_at' => now(),
                        'notes' => 'Payment verified by Safaricom STK Push callback.',
                    ]);
                } else {
                    if ($payment['method'] === 'mpesa') {
                        throw ValidationException::withMessages([
                            'mpesa' => 'M-Pesa payments must be confirmed through STK Push before sale completion.',
                        ]);
                    }

                    PosSalePayment::create([
                        'pos_sale_id' => $sale->id,
                        'payment_method' => $payment['method'],
                        'payment_status' => 'completed',
                        'amount' => $payment['amount'],
                        'transaction_reference' => $payment['reference'],
                        'provider_reference' => null,
                        'payer_reference' => null,
                        'paid_at' => now(),
                        'notes' => $payment['notes'],
                        'received_by' => $userId,
                    ]);
                }

                if ($payment['method'] === 'cash') {
                    $cashTotal = round(
                        $cashTotal + $payment['amount'],
                        2
                    );
                }
            }

            $paymentStatus = match (true) {
                $balanceDue <= 0 => 'paid',
                $paidTotal > 0 => 'partially_paid',
                default => 'unpaid',
            };

            $saleStatus = $balanceDue > 0 ? 'credit' : 'completed';

            $sale->update([
                'sale_status' => $saleStatus,
                'amount_paid' => $paidTotal,
                'balance_due' => $balanceDue,
                'payment_status' => $paymentStatus,
                'sold_at' => now(),
                'completed_by' => $userId,
            ]);

            if ($cashTotal > 0) {
                $session->cash_sales_total = round(
                    (float) $session->cash_sales_total + $cashTotal,
                    2
                );

                $session->refreshReconciliationTotals();
            }

            $this->recordSaleAccountingJournal(
                $sale,
                $validatedPayments,
                $balanceDue
            );

            $this->recordAudit(
                $sale,
                $saleStatus === 'credit'
                    ? 'credit_sale_created'
                    : 'sale_completed',
                $saleStatus === 'credit'
                    ? 'Credit sale recorded. Stock deducted, accounting journal posted and outstanding customer balance created.'
                    : 'Sale completed successfully. Inventory allocated, payment recorded and accounting journal posted.',
                $userId,
                [
                    'total_amount' => $totalAmount,
                    'amount_paid' => $paidTotal,
                    'balance_due' => $balanceDue,
                    'sale_status' => $saleStatus,
                    'payment_status' => $paymentStatus,
                    'cash_received' => $cashTotal,
                    'payment_count' => count($validatedPayments),
                ]
            );

            return $sale->fresh([
                'session',
                'customer',
                'items.medicine',
                'items.inventoryBatch',
                'items.batchAllocations.inventoryBatch',
                'payments',
                'auditLogs.performer',
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Sale Accounting
    |--------------------------------------------------------------------------
    */

    protected function recordSaleAccountingJournal(
        PosSale $sale,
        array $payments,
        float $balanceDue
    ): void {
        $existingJournal = $this->accountingService->findSourceJournal(
            PosSale::class,
            (int) $sale->id,
            'pos_sale_completed'
        );

        if ($existingJournal) {
            throw ValidationException::withMessages([
                'sale' => 'An accounting journal already exists for this sale.',
            ]);
        }

        $subtotal = round((float) $sale->subtotal, 2);
        $discount = round((float) $sale->discount_amount, 2);
        $tax = round((float) $sale->tax_amount, 2);
        $total = round((float) $sale->total_amount, 2);
        $revenue = round($subtotal - $discount, 2);
        $balanceDue = round($balanceDue, 2);

        if ($revenue < 0) {
            throw ValidationException::withMessages([
                'sale' => 'The sale discount cannot exceed the sale subtotal.',
            ]);
        }

        $paidTotal = round(
            array_sum(array_column($payments, 'amount')),
            2
        );

        if (abs(($paidTotal + $balanceDue) - $total) > 0.01) {
            throw ValidationException::withMessages([
                'sale' => 'The sale payment and outstanding balance do not reconcile with the sale total.',
            ]);
        }

        $lines = [];
        $paymentsByMethod = [];

        foreach ($payments as $payment) {
            $method = strtolower((string) $payment['method']);
            $accountCode = self::PAYMENT_ACCOUNTS[$method] ?? null;

            if (!$accountCode) {
                throw ValidationException::withMessages([
                    'payments' => "The payment method '{$method}' does not have an accounting account mapping.",
                ]);
            }

            $paymentsByMethod[$method] = round(
                ($paymentsByMethod[$method] ?? 0) + (float) $payment['amount'],
                2
            );
        }

        foreach ($paymentsByMethod as $method => $amount) {
            if ($amount <= 0) {
                continue;
            }

            $account = $this->getActiveAccount(
                self::PAYMENT_ACCOUNTS[$method],
                'Payment account for ' . $method
            );

            $lines[] = [
                'account_id' => $account->id,
                'debit' => $amount,
                'credit' => 0,
                'description' => 'POS sale collection through ' . $method,
            ];
        }

        if ($balanceDue > 0) {
            $receivableAccount = $this->getActiveAccount(
                self::ACCOUNT_RECEIVABLE,
                'Accounts Receivable'
            );

            $lines[] = [
                'account_id' => $receivableAccount->id,
                'debit' => $balanceDue,
                'credit' => 0,
                'description' => 'Outstanding customer balance',
            ];
        }

        if ($revenue > 0) {
            $salesAccount = $this->getActiveAccount(
                self::ACCOUNT_SALES_REVENUE,
                'Medicine Sales Revenue'
            );

            $lines[] = [
                'account_id' => $salesAccount->id,
                'debit' => 0,
                'credit' => $revenue,
                'description' => 'Medicine sales revenue after discounts',
            ];
        }

        if ($tax > 0) {
            $vatAccount = $this->getActiveAccount(
                self::ACCOUNT_VAT_OUTPUT,
                'VAT Output'
            );

            $lines[] = [
                'account_id' => $vatAccount->id,
                'debit' => 0,
                'credit' => $tax,
                'description' => 'VAT collected on medicine sales',
            ];
        }

        $allocations = PosSaleBatchAllocation::query()
            ->whereIn(
                'pos_sale_item_id',
                PosSaleItem::query()
                    ->where('pos_sale_id', $sale->id)
                    ->select('id')
            )
            ->get();

        if ($allocations->isEmpty()) {
            throw ValidationException::withMessages([
                'stock' => 'No stock batch allocations were recorded for this sale. Accounting cannot be posted.',
            ]);
        }

        $costOfGoodsSold = 0;

        foreach ($allocations as $allocation) {
            $costOfGoodsSold +=
                (float) $allocation->quantity *
                (float) $allocation->unit_cost;
        }

        $costOfGoodsSold = round($costOfGoodsSold, 2);

        if ($costOfGoodsSold < 0) {
            throw ValidationException::withMessages([
                'stock' => 'The calculated cost of goods sold cannot be negative.',
            ]);
        }

        if ($costOfGoodsSold > 0) {
            $cogsAccount = $this->getActiveAccount(
                self::ACCOUNT_COGS,
                'Medicine Cost of Sales'
            );

            $inventoryAccount = $this->getActiveAccount(
                self::ACCOUNT_INVENTORY,
                'Medicine Inventory'
            );

            $lines[] = [
                'account_id' => $cogsAccount->id,
                'debit' => $costOfGoodsSold,
                'credit' => 0,
                'description' => 'Cost of medicines sold using actual batch costs',
            ];

            $lines[] = [
                'account_id' => $inventoryAccount->id,
                'debit' => 0,
                'credit' => $costOfGoodsSold,
                'description' => 'Reduction of inventory at actual batch cost',
            ];
        }

        $totalDebits = round(array_sum(array_column($lines, 'debit')), 2);
        $totalCredits = round(array_sum(array_column($lines, 'credit')), 2);

        if (abs($totalDebits - $totalCredits) > 0.01) {
            throw ValidationException::withMessages([
                'accounting' => sprintf(
                    'The POS accounting journal does not balance. Debits: KSh %s. Credits: KSh %s.',
                    number_format($totalDebits, 2),
                    number_format($totalCredits, 2)
                ),
            ]);
        }

        if (count($lines) < 2) {
            throw ValidationException::withMessages([
                'accounting' => 'The POS accounting journal must contain at least two lines.',
            ]);
        }

        $this->accountingService->record([
            'entry_date' => $sale->sold_at
                ? $sale->sold_at->toDateString()
                : now()->toDateString(),
            'description' => 'POS sale ' . $sale->sale_number,
            'source_type' => PosSale::class,
            'source_id' => $sale->id,
            'event_key' => 'pos_sale_completed',
            'metadata' => [
                'sale_number' => $sale->sale_number,
                'customer_id' => $sale->customer_id,
                'pos_session_id' => $sale->pos_session_id,
                'subtotal' => $subtotal,
                'discount_amount' => $discount,
                'net_sales_revenue' => $revenue,
                'tax_amount' => $tax,
                'total_amount' => $total,
                'amount_paid' => $paidTotal,
                'balance_due' => $balanceDue,
                'cost_of_goods_sold' => $costOfGoodsSold,
                'payment_methods' => $paymentsByMethod,
                'allocation_count' => $allocations->count(),
            ],
            'lines' => $lines,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Additional Customer Payment
    |--------------------------------------------------------------------------
    */

    public function recordAdditionalPayment(
        int $saleId,
        array $payment,
        int $userId
    ): PosSale {
        return DB::transaction(function () use ($saleId, $payment, $userId) {
            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            if (!in_array($sale->sale_status, ['credit', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'sale' => 'Additional payments can only be recorded against finalized sales.',
                ]);
            }

            $currentBalance = round((float) $sale->balance_due, 2);

            if ($currentBalance <= 0) {
                throw ValidationException::withMessages([
                    'payment' => 'This sale has no outstanding balance.',
                ]);
            }

            $session = $this->getOrCreateOperatorSession($userId);

            $validated = $this->validatePayments(
                [$payment],
                $currentBalance
            );

            $payment = $validated[0];

            // M-Pesa must be received through the STK Push callback workflow.
            if ($payment['method'] === 'mpesa') {
                throw ValidationException::withMessages([
                    'payment_method' => 'Use the M-Pesa STK Push option to collect M-Pesa payments.',
                ]);
            }

            $paymentRecord = PosSalePayment::create([
                'pos_sale_id' => $sale->id,
                'payment_method' => $payment['method'],
                'payment_status' => 'completed',
                'amount' => $payment['amount'],
                'transaction_reference' => $payment['reference'],
                'provider_reference' => null,
                'payer_reference' => null,
                'paid_at' => now(),
                'notes' => $payment['notes'],
                'received_by' => $userId,
            ]);

            $newPaid = round(
                (float) $sale->amount_paid + $payment['amount'],
                2
            );

            $newBalance = round(
                max(0, (float) $sale->total_amount - $newPaid),
                2
            );

            $newSaleStatus = $newBalance <= 0 ? 'completed' : 'credit';
            $newPaymentStatus = $newBalance <= 0 ? 'paid' : 'partially_paid';

            $sale->update([
                'sale_status' => $newSaleStatus,
                'amount_paid' => $newPaid,
                'balance_due' => $newBalance,
                'payment_status' => $newPaymentStatus,
            ]);

            $this->recordAdditionalPaymentJournal($sale, $paymentRecord);

            if ($payment['method'] === 'cash') {
                $session->cash_in_total = round(
                    (float) $session->cash_in_total + $payment['amount'],
                    2
                );

                $session->refreshReconciliationTotals();
            }

            $this->recordAudit(
                $sale,
                'additional_payment_received',
                $newBalance <= 0
                    ? 'Outstanding credit balance fully paid. Sale moved to completed.'
                    : 'Additional payment received against outstanding credit balance.',
                $userId,
                [
                    'payment_method' => $payment['method'],
                    'amount_received' => $payment['amount'],
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'sale_status' => $newSaleStatus,
                    'receiving_session_id' => $session->id,
                    'payment_record_id' => $paymentRecord->id,
                ]
            );

            return $sale->fresh([
                'customer',
                'items',
                'payments',
                'auditLogs.performer',
            ]);
        }, 3);
    }

    protected function recordAdditionalPaymentJournal(
        PosSale $sale,
        PosSalePayment $payment
    ): void {
        $existingJournal = $this->accountingService->findSourceJournal(
            PosSalePayment::class,
            (int) $payment->id,
            'pos_sale_additional_payment_received'
        );

        if ($existingJournal) {
            throw ValidationException::withMessages([
                'payment' => 'An accounting journal already exists for this customer payment.',
            ]);
        }

        $method = strtolower((string) $payment->payment_method);
        $accountCode = self::PAYMENT_ACCOUNTS[$method] ?? null;

        if (!$accountCode) {
            throw ValidationException::withMessages([
                'payment_method' => "The payment method '{$method}' does not have an accounting account mapping.",
            ]);
        }

        $amount = round((float) $payment->amount, 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'payment' => 'The additional payment amount must be greater than zero.',
            ]);
        }

        $paymentAccount = $this->getActiveAccount($accountCode, 'Payment account');
        $receivableAccount = $this->getActiveAccount(
            self::ACCOUNT_RECEIVABLE,
            'Accounts Receivable'
        );

        $this->accountingService->record([
            'entry_date' => $payment->paid_at
                ? $payment->paid_at->toDateString()
                : now()->toDateString(),
            'description' => 'Customer payment for POS sale ' . $sale->sale_number,
            'source_type' => PosSalePayment::class,
            'source_id' => $payment->id,
            'event_key' => 'pos_sale_additional_payment_received',
            'metadata' => [
                'sale_id' => $sale->id,
                'sale_number' => $sale->sale_number,
                'customer_id' => $sale->customer_id,
                'payment_id' => $payment->id,
                'payment_method' => $method,
                'amount' => $amount,
                'transaction_reference' => $payment->transaction_reference,
            ],
            'lines' => [
                [
                    'account_id' => $paymentAccount->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => 'Customer collection through ' . $method,
                ],
                [
                    'account_id' => $receivableAccount->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => 'Settlement of customer receivable',
                ],
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Direct M-Pesa C2B Reconciliation
    |--------------------------------------------------------------------------
    */

    public function reconcileC2bTransaction(
        int $transactionId,
        int $saleId,
        int $userId
    ): PosSale {
        return DB::transaction(function () use (
            $transactionId,
            $saleId,
            $userId
        ) {
            $transaction = MpesaC2bTransaction::query()
                ->lockForUpdate()
                ->findOrFail($transactionId);

            if ($transaction->reconciliation_status !== 'received') {
                throw ValidationException::withMessages([
                    'transaction' => 'This M-Pesa transaction has already been reconciled or is not available for allocation.',
                ]);
            }

            if (empty($transaction->transaction_id)) {
                throw ValidationException::withMessages([
                    'transaction' => 'The M-Pesa transaction has no valid receipt number.',
                ]);
            }

            if (!in_array($transaction->channel, ['paybill', 'till'], true)) {
                throw ValidationException::withMessages([
                    'transaction' => 'The M-Pesa transaction has an invalid payment channel.',
                ]);
            }

            $amount = round((float) $transaction->amount, 2);

            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'The M-Pesa transaction amount must be greater than zero.',
                ]);
            }

            $receipt = trim((string) $transaction->transaction_id);

            // Prevent the same receipt from being used by another payment.
            $existingPayment = PosSalePayment::query()
                ->where('payment_method', 'mpesa')
                ->where('transaction_reference', $receipt)
                ->lockForUpdate()
                ->first();

            if ($existingPayment) {
                throw ValidationException::withMessages([
                    'transaction' => 'This M-Pesa receipt has already been recorded against another POS payment.',
                ]);
            }

            $sale = PosSale::query()
                ->lockForUpdate()
                ->findOrFail($saleId);

            // Direct C2B reconciliation is for finalized sales only.
            if (!in_array($sale->sale_status, ['credit', 'completed'], true)) {
                throw ValidationException::withMessages([
                    'sale' => 'Only finalized credit sales can receive direct M-Pesa C2B payments.',
                ]);
            }

            $balance = round((float) $sale->balance_due, 2);

            if ($balance <= 0) {
                throw ValidationException::withMessages([
                    'sale' => 'This sale has no outstanding balance.',
                ]);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'The M-Pesa payment of KSh %s exceeds the outstanding sale balance of KSh %s. Manual review is required.',
                        number_format($amount, 2),
                        number_format($balance, 2)
                    ),
                ]);
            }

            $payment = PosSalePayment::create([
                'pos_sale_id' => $sale->id,
                'payment_method' => 'mpesa',
                'payment_status' => 'completed',
                'amount' => $amount,
                'transaction_reference' => $receipt,
                'provider_reference' => null,
                'payer_reference' => $transaction->phone_number,
                'paid_at' => $transaction->transacted_at ?? now(),
                'notes' => sprintf(
                    'Direct M-Pesa C2B payment received through %s. Receipt: %s. Account reference: %s.',
                    strtoupper($transaction->channel),
                    $receipt,
                    $transaction->bill_reference ?: 'Not provided'
                ),
                'received_by' => $userId,
            ]);

            $newPaid = round(
                (float) $sale->amount_paid + $amount,
                2
            );

            $newBalance = round(
                max(0, (float) $sale->total_amount - $newPaid),
                2
            );

            $newSaleStatus = $newBalance <= 0
                ? 'completed'
                : 'credit';

            $newPaymentStatus = $newBalance <= 0
                ? 'paid'
                : 'partially_paid';

            $sale->update([
                'sale_status' => $newSaleStatus,
                'amount_paid' => $newPaid,
                'balance_due' => $newBalance,
                'payment_status' => $newPaymentStatus,
            ]);

            // Debit M-Pesa and credit Accounts Receivable.
            $this->recordAdditionalPaymentJournal(
                $sale,
                $payment
            );

            // Link the original Safaricom transaction to the POS payment.
            $transaction->update([
                'pos_sale_id' => $sale->id,
                'pos_sale_payment_id' => $payment->id,
                'reconciliation_status' => 'reconciled',
                'reconciliation_notes' => sprintf(
                    'Reconciled by user %d against sale %s. Payment: KSh %s.',
                    $userId,
                    $sale->sale_number,
                    number_format($amount, 2)
                ),
            ]);

            $this->recordAudit(
                $sale,
                'mpesa_c2b_payment_reconciled',
                'Direct M-Pesa C2B payment reconciled against the outstanding POS sale balance.',
                $userId,
                [
                    'c2b_transaction_id' => $transaction->id,
                    'receipt_number' => $receipt,
                    'channel' => $transaction->channel,
                    'payment_id' => $payment->id,
                    'amount_received' => $amount,
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'sale_status' => $newSaleStatus,
                ]
            );

            return $sale->fresh([
                'customer',
                'items',
                'payments',
                'auditLogs.performer',
            ]);
        }, 3);
    }


    /*
    |--------------------------------------------------------------------------
    | Customer Credit Validation
    |--------------------------------------------------------------------------
    */

    protected function validateCustomerCredit(
        int $customerId,
        float $newBalance
    ): void {
        $customer = DB::table('patients_customers')
            ->where('id', $customerId)
            ->lockForUpdate()
            ->first();

        if (!$customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'The selected customer could not be found.',
            ]);
        }

        if (!(bool) $customer->is_active) {
            throw ValidationException::withMessages([
                'customer_id' => 'This customer is inactive and cannot receive credit.',
            ]);
        }

        if (!(bool) $customer->is_customer) {
            throw ValidationException::withMessages([
                'customer_id' => 'The selected record is not registered as a customer.',
            ]);
        }

        if (!(bool) $customer->allow_credit) {
            throw ValidationException::withMessages([
                'customer_id' => 'Credit sales are not enabled for this customer.',
            ]);
        }

        $creditLimit = round((float) ($customer->credit_limit ?? 0), 2);

        if ($creditLimit <= 0) {
            throw ValidationException::withMessages([
                'customer_id' => 'This customer does not have a valid credit limit. Set a credit limit before allowing credit sales.',
            ]);
        }

        $existingOutstanding = round(
            (float) PosSale::query()
                ->where('customer_id', $customerId)
                ->whereIn('sale_status', ['credit', 'completed'])
                ->where('balance_due', '>', 0)
                ->sum('balance_due'),
            2
        );

        $projectedOutstanding = round(
            $existingOutstanding + $newBalance,
            2
        );

        if ($projectedOutstanding - $creditLimit > 0.009) {
            $availableCredit = max(
                0,
                round($creditLimit - $existingOutstanding, 2)
            );

            throw ValidationException::withMessages([
                'customer_id' => sprintf(
                    'This credit sale exceeds the customer credit limit. Credit limit: KSh %s. Existing outstanding debt: KSh %s. Available credit: KSh %s. New outstanding amount: KSh %s.',
                    number_format($creditLimit, 2),
                    number_format($existingOutstanding, 2),
                    number_format($availableCredit, 2),
                    number_format($newBalance, 2)
                ),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Allocation
    |--------------------------------------------------------------------------
    */

    protected function allocateItemStock(
        PosSaleItem $item,
        PosSale $sale,
        int $userId
    ): void {
        if (!$item->inventory_batch_id) {
            throw ValidationException::withMessages([
                'stock' => sprintf(
                    'The cart item "%s" has no assigned inventory batch. Remove it and add it again.',
                    $item->medicine_name
                ),
            ]);
        }

        $batch = InventoryBatch::query()
            ->lockForUpdate()
            ->find($item->inventory_batch_id);

        $this->ensureBatchIsEligible($batch, (int) $item->medicine_id);

        $requiredQuantity = round((float) $item->quantity, 3);
        $availableQuantity = round((float) $batch->available_quantity, 3);

        if ($availableQuantity < $requiredQuantity) {
            throw ValidationException::withMessages([
                'stock' => sprintf(
                    'Insufficient stock for %s. Required: %s; available in the selected batch: %s. Please remove and add the item again.',
                    $item->medicine_name,
                    number_format($requiredQuantity, 3),
                    number_format($availableQuantity, 3)
                ),
            ]);
        }

        $currentSellingPrice = round((float) $batch->selling_price, 2);
        $cartSellingPrice = round((float) $item->unit_price, 2);

        if (abs($currentSellingPrice - $cartSellingPrice) > 0.009) {
            throw ValidationException::withMessages([
                'price' => sprintf(
                    'The selling price for %s has changed. Remove the item and add it again to use the current price.',
                    $item->medicine_name
                ),
            ]);
        }

        $unitCost = round((float) $batch->purchase_price, 4);

        if ($unitCost < 0) {
            throw ValidationException::withMessages([
                'stock' => 'The selected batch has an invalid purchase cost.',
            ]);
        }

        $before = $availableQuantity;
        $after = round($before - $requiredQuantity, 3);

        $batch->available_quantity = $after;
        $batch->updated_by = $userId;
        $batch->save();

        $allocation = PosSaleBatchAllocation::create([
            'pos_sale_item_id' => $item->id,
            'inventory_batch_id' => $batch->id,
            'quantity' => $requiredQuantity,
            'unit_cost' => $unitCost,
        ]);

        $item->unit_cost = $unitCost;
        $item->save();

        StockMovement::create([
            'medicine_id' => $item->medicine_id,
            'inventory_batch_id' => $batch->id,
            'movement_number' => $this->generateMovementNumber(),
            'movement_type' => 'pos_sale',
            'quantity_before' => $before,
            'quantity_in' => 0,
            'quantity_out' => $requiredQuantity,
            'quantity_after' => $after,
            'unit_cost' => $unitCost,
            'total_cost' => round($requiredQuantity * $unitCost, 2),
            'stock_receipt_id' => null,
            'stock_receipt_item_id' => null,
            'dispensing_id' => null,
            'dispensing_item_id' => null,
            'reference_type' => PosSale::class,
            'reference_id' => $sale->id,
            'movement_date' => now(),
            'description' => 'Stock issued through POS sale ' . $sale->sale_number,
            'performed_by' => $userId,
            'created_by' => $userId,
        ]);

        $this->recordAudit(
            $sale,
            'stock_deducted',
            sprintf(
                '%s: %s units deducted from batch %s.',
                $item->medicine_name,
                number_format($requiredQuantity, 3),
                $batch->batch_number ?: $batch->batch_code
            ),
            $userId,
            [
                'sale_item_id' => $item->id,
                'allocation_id' => $allocation->id,
                'medicine_id' => $item->medicine_id,
                'inventory_batch_id' => $batch->id,
                'quantity_before' => $before,
                'quantity_deducted' => $requiredQuantity,
                'quantity_after' => $after,
                'unit_cost' => $unitCost,
                'total_cost' => round($requiredQuantity * $unitCost, 2),
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Payment Validation
    |--------------------------------------------------------------------------
    */

    protected function validatePayments(
        array $payments,
        float $totalAmount,
        bool $allowVerifiedMpesa = false
    ): array {
        $allowedMethods = [
            'cash',
            'mpesa',
            'card',
            'bank_transfer',
            'other',
        ];

        $validated = [];
        $paymentTotal = 0;

        foreach ($payments as $index => $payment) {
            if (!is_array($payment)) {
                throw ValidationException::withMessages([
                    'payments' => 'Invalid payment information.',
                ]);
            }

            $method = $payment['method'] ?? null;
            $amount = $payment['amount'] ?? null;

            if (!in_array($method, $allowedMethods, true)) {
                throw ValidationException::withMessages([
                    "payments.{$index}.method" => 'Select a valid payment method.',
                ]);
            }

            if ($method === 'mpesa' && !$allowVerifiedMpesa) {
                throw ValidationException::withMessages([
                    "payments.{$index}.method" => 'M-Pesa payments must be collected through STK Push and confirmed by Safaricom.',
                ]);
            }

            if (!is_numeric($amount) || (float) $amount <= 0) {
                throw ValidationException::withMessages([
                    "payments.{$index}.amount" => 'Payment amount must be greater than zero.',
                ]);
            }

            $amount = round((float) $amount, 2);

            $reference = isset($payment['reference'])
                ? trim((string) $payment['reference'])
                : null;

            $notes = isset($payment['notes'])
                ? trim((string) $payment['notes'])
                : null;

            if ($method === 'bank_transfer' && empty($reference)) {
                throw ValidationException::withMessages([
                    "payments.{$index}.reference" => 'Enter a transaction reference for this bank transfer.',
                ]);
            }

            $paymentTotal = round($paymentTotal + $amount, 2);

            $validated[] = [
                'method' => $method,
                'amount' => $amount,
                'reference' => $reference ?: null,
                'notes' => $notes ?: null,
            ];
        }

        if ($paymentTotal - $totalAmount > 0.009) {
            throw ValidationException::withMessages([
                'payments' => sprintf(
                    'Payment entered cannot exceed the outstanding amount of KSh %s.',
                    number_format($totalAmount, 2)
                ),
            ]);
        }

        return $validated;
    }

    /*
    |--------------------------------------------------------------------------
    | Sale Totals
    |--------------------------------------------------------------------------
    */

    protected function recalculateSale(PosSale $sale): void
    {
        $items = PosSaleItem::query()
            ->where('pos_sale_id', $sale->id)
            ->get();

        $subtotal = round((float) $items->sum('line_subtotal'), 2);
        $discount = round((float) $items->sum('discount_amount'), 2);
        $tax = round((float) $items->sum('tax_amount'), 2);
        $total = round($subtotal - $discount + $tax, 2);

        $sale->update([
            'subtotal' => $subtotal,
            'discount_amount' => $discount,
            'tax_amount' => $tax,
            'total_amount' => $total,
            'balance_due' => $total,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Account Lookup
    |--------------------------------------------------------------------------
    */

    protected function getActiveAccount(
        string $code,
        string $label
    ): Account {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'accounting' => "{$label} account ({$code}) is missing or inactive. Activate or configure it in the Chart of Accounts before posting.",
            ]);
        }

        return $account;
    }

    /*
    |--------------------------------------------------------------------------
    | Medicine Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureMedicineCanBeSold(Medicine $medicine): void
    {
        if (!$medicine->is_active) {
            throw ValidationException::withMessages([
                'medicine' => 'This medicine is inactive and cannot be sold.',
            ]);
        }

        if ($medicine->prescription_required || $medicine->is_controlled) {
            throw ValidationException::withMessages([
                'medicine' => 'This medicine requires prescription or authorization verification before POS sale.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Batch Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureBatchIsEligible(
        ?InventoryBatch $batch,
        int $medicineId
    ): void {
        if (!$batch) {
            throw ValidationException::withMessages([
                'stock' => 'The selected inventory batch no longer exists. Remove the item and add it again.',
            ]);
        }

        if ((int) $batch->medicine_id !== $medicineId) {
            throw ValidationException::withMessages([
                'stock' => 'The selected inventory batch does not belong to this medicine.',
            ]);
        }

        if (
            $batch->status !== 'active' ||
            !$batch->expiry_date ||
            $batch->expiry_date->lt(today()) ||
            (float) $batch->available_quantity <= 0
        ) {
            throw ValidationException::withMessages([
                'stock' => 'The selected batch is inactive, expired or out of stock. Remove the item and add it again.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Selling Price Validation
    |--------------------------------------------------------------------------
    */

    protected function validateSellingPrice(
        Medicine $medicine,
        float $unitPrice
    ): void {
        if ($unitPrice <= 0) {
            throw ValidationException::withMessages([
                'price' => 'The selected inventory batch does not have a valid selling price. Update the batch selling price before selling.',
            ]);
        }

        $minimumPrice = (float) ($medicine->minimum_selling_price ?? 0);

        if ($unitPrice < $minimumPrice) {
            throw ValidationException::withMessages([
                'price' => sprintf(
                    'The batch selling price is below the medicine minimum selling price of KSh %s.',
                    number_format($minimumPrice, 2)
                ),
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Quantity Validation
    |--------------------------------------------------------------------------
    */

    protected function validateQuantity(float $quantity): void
    {
        if (!is_finite($quantity) || $quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Quantity must be greater than zero.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Sale State
    |--------------------------------------------------------------------------
    */

    protected function ensureDraftSale(PosSale $sale): void
    {
        if ($sale->sale_status !== 'draft') {
            throw ValidationException::withMessages([
                'sale' => 'Only draft sales can be modified or completed.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Session Validation
    |--------------------------------------------------------------------------
    */

    protected function ensureSessionIsAvailable(
        PosSession $session,
        int $userId
    ): void {
        if ($session->status !== 'open') {
            throw ValidationException::withMessages([
                'session' => 'This operating session is no longer open.',
            ]);
        }

        if ((int) $session->opened_by !== $userId) {
            throw ValidationException::withMessages([
                'session' => 'You are not authorized to operate this session.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Audit Trail
    |--------------------------------------------------------------------------
    */

    protected function recordAudit(
        PosSale $sale,
        string $action,
        string $description,
        int $userId,
        array $metadata = []
    ): void {
        PosSaleAuditLog::create([
            'pos_sale_id' => $sale->id,
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
            'performed_by' => $userId,
            'performed_at' => now(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Stock Movement Number
    |--------------------------------------------------------------------------
    */

    protected function generateMovementNumber(): string
    {
        return 'POS-' .
            now()->format('Ymd') .
            '-' .
            strtoupper(Str::random(8));
    }
}
