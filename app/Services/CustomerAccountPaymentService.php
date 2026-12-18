<?php

namespace App\Services;

use App\Models\CustomerAccountPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\PatientCustomer;
use App\Models\PosSale;
use App\Models\PosSaleAuditLog;
use App\Models\PosSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerAccountPaymentService
{
    public function __construct(
        private readonly PosSaleService $posSaleService
    ) {
    }

    /**
     * Record a customer account repayment and automatically
     * allocate it to the oldest outstanding completed sales.
     *
     * Payment methods:
     * cash, mpesa, card, bank_transfer, other.
     */
    public function recordPayment(
        int $customerId,
        array $paymentData,
        int $userId
    ): CustomerAccountPayment {
        return DB::transaction(function () use (
            $customerId,
            $paymentData,
            $userId
        ) {
            /*
             * Get the current operator's session.
             * The session may be different from the sessions
             * in which the original credit sales were made.
             */
            $operatorSession = $this->posSaleService
                ->getOrCreateOperatorSession($userId);

            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($operatorSession->id);

            if (!$session->isOpen()) {
                throw ValidationException::withMessages([
                    'session' => 'The current POS session is not open.',
                ]);
            }

            /*
             * Lock the customer to prevent simultaneous repayments
             * from allocating against the same outstanding balances.
             *
             * Inactive or soft-deleted customers can still repay
             * existing debts.
             */
            $customer = PatientCustomer::withTrashed()
                ->whereKey($customerId)
                ->lockForUpdate()
                ->first();

            if (!$customer || !$customer->is_customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'The selected customer could not be found.',
                ]);
            }

            $method = $paymentData['method'] ?? null;
            $amount = $paymentData['amount'] ?? null;

            $allowedMethods = [
                'cash',
                'mpesa',
                'card',
                'bank_transfer',
                'other',
            ];

            if (!in_array($method, $allowedMethods, true)) {
                throw ValidationException::withMessages([
                    'method' => 'Select a valid payment method.',
                ]);
            }

            if (!is_numeric($amount) || !is_finite((float) $amount)) {
                throw ValidationException::withMessages([
                    'amount' => 'Enter a valid payment amount.',
                ]);
            }

            $amountCents = (int) round((float) $amount * 100);

            if ($amountCents <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Payment amount must be greater than zero.',
                ]);
            }

            $reference = trim(
                (string) ($paymentData['reference'] ?? '')
            );

            $notes = trim(
                (string) ($paymentData['notes'] ?? '')
            );

            if (
                in_array($method, ['mpesa', 'bank_transfer'], true)
                && $reference === ''
            ) {
                throw ValidationException::withMessages([
                    'reference' => 'A transaction reference is required for this payment method.',
                ]);
            }

            /*
             * Retrieve outstanding invoices in FIFO order:
             * oldest sale first, then lowest ID.
             */
            $outstandingSales = PosSale::query()
                ->where('customer_id', $customer->id)
                ->where('sale_status', 'completed')
                ->where('balance_due', '>', 0)
                ->orderBy('sold_at')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $outstandingCents = $outstandingSales->sum(
                fn (PosSale $sale) => (int) round(
                    (float) $sale->balance_due * 100
                )
            );

            if ($outstandingCents <= 0) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer has no outstanding POS credit balance.',
                ]);
            }

            if ($amountCents > $outstandingCents) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'The payment exceeds the outstanding customer balance of KSh %s.',
                        number_format($outstandingCents / 100, 2)
                    ),
                ]);
            }

            /*
             * Create one customer-level payment record.
             * It is not attached to just one invoice.
             */
            $accountPayment = CustomerAccountPayment::create([
                'customer_id' => $customer->id,
                'pos_session_id' => $session->id,
                'payment_method' => $method,
                'amount' => $amountCents / 100,
                'transaction_reference' => $reference ?: null,
                'provider_reference' => $paymentData['provider_reference'] ?? null,
                'payer_reference' => $paymentData['payer_reference'] ?? null,
                'payment_status' => 'completed',
                'paid_at' => now(),
                'notes' => $notes ?: null,
                'received_by' => $userId,
            ]);

            /*
             * Allocate the payment across the oldest outstanding
             * invoices until the entire payment is allocated.
             */
            $remainingCents = $amountCents;

            foreach ($outstandingSales as $sale) {
                if ($remainingCents <= 0) {
                    break;
                }

                $invoiceBalanceCents = (int) round(
                    (float) $sale->balance_due * 100
                );

                if ($invoiceBalanceCents <= 0) {
                    continue;
                }

                $allocatedCents = min(
                    $remainingCents,
                    $invoiceBalanceCents
                );

                $newPaidCents = (int) round(
                    (float) $sale->amount_paid * 100
                ) + $allocatedCents;

                $newBalanceCents = $invoiceBalanceCents
                    - $allocatedCents;

                $sale->update([
                    'amount_paid' => $newPaidCents / 100,
                    'balance_due' => $newBalanceCents / 100,
                    'payment_status' => $newBalanceCents <= 0
                        ? 'paid'
                        : 'partially_paid',
                ]);

                CustomerPaymentAllocation::create([
                    'customer_account_payment_id' => $accountPayment->id,
                    'pos_sale_id' => $sale->id,
                    'amount_allocated' => $allocatedCents / 100,
                ]);

                PosSaleAuditLog::create([
                    'pos_sale_id' => $sale->id,
                    'action' => 'customer_account_payment_allocated',
                    'description' => sprintf(
                        'Customer account repayment %s allocated KSh %s to this sale.',
                        $accountPayment->payment_number,
                        number_format($allocatedCents / 100, 2)
                    ),
                    'metadata' => [
                        'customer_account_payment_id' => $accountPayment->id,
                        'payment_number' => $accountPayment->payment_number,
                        'allocated_amount' => $allocatedCents / 100,
                        'payment_method' => $method,
                        'remaining_invoice_balance' => $newBalanceCents / 100,
                    ],
                    'performed_by' => $userId,
                    'performed_at' => now(),
                ]);

                $remainingCents -= $allocatedCents;
            }

            /*
             * The entire payment must be allocated.
             * Any unexpected discrepancy rolls back the transaction.
             */
            if ($remainingCents !== 0) {
                throw ValidationException::withMessages([
                    'payment' => 'The payment could not be fully allocated. No changes have been saved.',
                ]);
            }

            /*
             * Cash repayments are cash received against previous
             * credit sales, so they increase cash_in_total.
             *
             * M-Pesa, card and bank transfers do not affect
             * the physical cash drawer.
             */
            if ($method === 'cash') {
                $session->cash_in_total = round(
                    (float) $session->cash_in_total
                    + ($amountCents / 100),
                    2
                );

                $session->refreshReconciliationTotals();
            }

            return $accountPayment->fresh([
                'customer',
                'session',
                'receiver',
                'allocations.sale',
            ]);
        }, 3);
    }

    /**
     * Get the total outstanding balance for a customer.
     */
    public function getOutstandingBalance(int $customerId): float
    {
        return round(
            (float) PosSale::query()
                ->where('customer_id', $customerId)
                ->where('sale_status', 'completed')
                ->where('balance_due', '>', 0)
                ->sum('balance_due'),
            2
        );
    }

    /**
     * Get the customer's completed credit sales.
     */
    public function getOutstandingSales(int $customerId)
    {
        return PosSale::query()
            ->where('customer_id', $customerId)
            ->where('sale_status', 'completed')
            ->where('balance_due', '>', 0)
            ->orderBy('sold_at')
            ->orderBy('id')
            ->get();
    }
}
