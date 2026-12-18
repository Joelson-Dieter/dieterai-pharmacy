<?php

namespace App\Http\Controllers;

use App\Models\Account;
use App\Models\CustomerAccountPayment;
use App\Models\CustomerPaymentAllocation;
use App\Models\PatientCustomer;
use App\Models\PosSale;
use App\Models\PosSaleAuditLog;
use App\Models\PosSession;
use App\Services\AccountingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerAccountPaymentController extends Controller
{
    public function index(Request $request)
    {
        $query = CustomerAccountPayment::query()
            ->with(['customer', 'receiver', 'session']);

        if ($request->filled('search')) {
            $search = trim($request->input('search'));

            $query->where(function ($q) use ($search) {
                $q->where('payment_number', 'like', "%{$search}%")
                    ->orWhere('transaction_reference', 'like', "%{$search}%")
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where(function ($nameQuery) use ($search) {
                            $nameQuery->where('first_name', 'like', "%{$search}%")
                                ->orWhere('middle_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('code', 'like', "%{$search}%")
                                ->orWhere('phone', 'like', "%{$search}%");
                        });
                    });
            });
        }

        if ($request->filled('method')) {
            $query->where('payment_method', $request->input('method'));
        }

        if ($request->filled('status')) {
            $query->where('payment_status', $request->input('status'));
        }

        $payments = $query
            ->latest('paid_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $statistics = [
            'total_payments' => CustomerAccountPayment::completed()->count(),
            'total_received' => CustomerAccountPayment::completed()->sum('amount'),
            'cash_received' => CustomerAccountPayment::completed()->byMethod('cash')->sum('amount'),
            'mpesa_received' => CustomerAccountPayment::completed()->byMethod('mpesa')->sum('amount'),
        ];

        return view('customer-account-payments.index', compact(
            'payments',
            'statistics'
        ));
    }

    public function create(Request $request)
    {
        $customers = PatientCustomer::query()
            ->customers()
            ->active()
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();

        $selectedCustomer = null;

        if ($request->filled('customer_id')) {
            $selectedCustomer = PatientCustomer::query()
                ->customers()
                ->find($request->integer('customer_id'));
        }

        $outstandingSales = collect();

        if ($selectedCustomer) {
            $outstandingSales = $this->getOutstandingSalesQuery(
                (int) $selectedCustomer->id
            )
                ->with('items')
                ->get();
        }

        return view('customer-account-payments.create', compact(
            'customers',
            'selectedCustomer',
            'outstandingSales'
        ));
    }

    /**
     * Record a customer repayment, allocate it to outstanding sales,
     * and post the corresponding General Ledger journal.
     */
    public function store(Request $request, AccountingService $accounting)
    {
        $validated = $request->validate([
            'customer_id' => [
                'required',
                'integer',
                'exists:patients_customers,id',
            ],
            'pos_sale_id' => [
                'nullable',
                'integer',
                'exists:pos_sales,id',
            ],
            'payment_method' => [
                'required',
                'in:cash,mpesa,card,bank_transfer,other',
            ],
            'amount' => [
                'required',
                'numeric',
                'gt:0',
                'max:9999999999999.99',
            ],
            'transaction_reference' => [
                'nullable',
                'string',
                'max:150',
                'required_if:payment_method,mpesa,bank_transfer',
            ],
            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ]);

        $userId = (int) $request->user()->id;

        $result = DB::transaction(function () use (
            $validated,
            $userId,
            $accounting
        ) {
            $customer = PatientCustomer::query()
                ->lockForUpdate()
                ->findOrFail($validated['customer_id']);

            if (!$customer->is_active) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer is inactive. Account payments cannot be recorded.',
                ]);
            }

            if (!$customer->is_customer) {
                throw ValidationException::withMessages([
                    'customer_id' => 'The selected record is not registered as a customer.',
                ]);
            }

            $salesQuery = $this->getOutstandingSalesQuery(
                (int) $customer->id
            );

            if (!empty($validated['pos_sale_id'])) {
                $salesQuery->whereKey($validated['pos_sale_id']);
            }

            $sales = $salesQuery
                ->lockForUpdate()
                ->get();

            if ($sales->isEmpty()) {
                throw ValidationException::withMessages([
                    'customer_id' => 'This customer has no outstanding credit sales.',
                ]);
            }

            $outstandingTotal = round((float) $sales->sum('balance_due'), 2);
            $amount = round((float) $validated['amount'], 2);

            if ($amount > $outstandingTotal + 0.009) {
                throw ValidationException::withMessages([
                    'amount' => sprintf(
                        'The payment exceeds the outstanding balance. Outstanding amount: KSh %s.',
                        number_format($outstandingTotal, 2)
                    ),
                ]);
            }

            $session = PosSession::query()
                ->where('status', 'open')
                ->where('opened_by', $userId)
                ->lockForUpdate()
                ->first();

            $payment = CustomerAccountPayment::create([
                'customer_id' => $customer->id,
                'pos_session_id' => $session?->id,
                'payment_method' => $validated['payment_method'],
                'amount' => $amount,
                'transaction_reference' => $validated['transaction_reference'] ?? null,
                'provider_reference' => null,
                'payer_reference' => null,
                'payment_status' => 'completed',
                'paid_at' => now(),
                'notes' => $validated['notes'] ?? null,
                'received_by' => $userId,
            ]);

            $remainingAmount = $amount;
            $allocationCount = 0;

            foreach ($sales as $sale) {
                if ($remainingAmount <= 0) {
                    break;
                }

                $currentBalance = round((float) $sale->balance_due, 2);

                if ($currentBalance <= 0) {
                    continue;
                }

                $allocatedAmount = round(
                    min($remainingAmount, $currentBalance),
                    2
                );

                if ($allocatedAmount <= 0) {
                    continue;
                }

                CustomerPaymentAllocation::create([
                    'customer_account_payment_id' => $payment->id,
                    'pos_sale_id' => $sale->id,
                    'amount_allocated' => $allocatedAmount,
                ]);

                $newBalance = round(
                    max(0, $currentBalance - $allocatedAmount),
                    2
                );

                $newPaid = round(
                    (float) $sale->total_amount - $newBalance,
                    2
                );

                $fullyPaid = $newBalance <= 0;

                $newSaleStatus = $fullyPaid ? 'completed' : 'credit';
                $newPaymentStatus = $fullyPaid ? 'paid' : 'partially_paid';

                $sale->update([
                    'amount_paid' => $newPaid,
                    'balance_due' => $newBalance,
                    'sale_status' => $newSaleStatus,
                    'payment_status' => $newPaymentStatus,
                ]);

                PosSaleAuditLog::create([
                    'pos_sale_id' => $sale->id,
                    'action' => 'customer_account_payment_allocated',
                    'description' => sprintf(
                        'Customer account payment %s allocated KSh %s to sale %s. Remaining balance: KSh %s.',
                        $payment->payment_number,
                        number_format($allocatedAmount, 2),
                        $sale->sale_number,
                        number_format($newBalance, 2)
                    ),
                    'metadata' => [
                        'customer_account_payment_id' => $payment->id,
                        'payment_number' => $payment->payment_number,
                        'allocated_amount' => $allocatedAmount,
                        'amount_paid' => $newPaid,
                        'balance_due' => $newBalance,
                        'sale_status' => $newSaleStatus,
                        'payment_status' => $newPaymentStatus,
                    ],
                    'performed_by' => $userId,
                    'performed_at' => now(),
                ]);

                $remainingAmount = round(
                    $remainingAmount - $allocatedAmount,
                    2
                );

                $allocationCount++;
            }

            if ($remainingAmount > 0.009) {
                throw ValidationException::withMessages([
                    'amount' => 'The payment could not be fully allocated. No payment has been saved. Please refresh the customer account and try again.',
                ]);
            }

            /*
             * Post the customer repayment to the General Ledger.
             *
             * Debit: the account receiving the money.
             * Credit: Accounts Receivable.
             *
             * This is a repayment of an existing receivable,
             * not new sales revenue.
             */
            $this->recordAccountingEntry(
                $payment,
                $accounting
            );

            $cashSessionRecorded = false;

            if (
                $validated['payment_method'] === 'cash'
                && $session
            ) {
                $session->cash_in_total = round(
                    (float) $session->cash_in_total + $amount,
                    2
                );

                $session->refreshReconciliationTotals();

                $cashSessionRecorded = true;
            }

            return [
                'payment' => $payment,
                'allocation_count' => $allocationCount,
                'cash_session_recorded' => $cashSessionRecorded,
            ];
        }, 3);

        $message = sprintf(
            'Customer payment %s recorded successfully and allocated across %d sale(s).',
            $result['payment']->payment_number,
            $result['allocation_count']
        );

        if (
            $validated['payment_method'] === 'cash'
            && !$result['cash_session_recorded']
        ) {
            $message .= ' No open POS session belongs to you, so this cash receipt was not added to a register cash reconciliation.';
        }

        return redirect()
            ->route('customer-account-payments.show', $result['payment'])
            ->with('success', $message);
    }

    /**
     * Create the customer account repayment journal.
     */
    private function recordAccountingEntry(
        CustomerAccountPayment $payment,
        AccountingService $accounting
    ): void {
        $accountCode = match ($payment->payment_method) {
            'cash' => '1110',
            'mpesa' => '1130',
            'card', 'bank_transfer' => '1120',
            default => null,
        };

        if (!$accountCode) {
            throw ValidationException::withMessages([
                'payment_method' => 'The selected payment method has no configured General Ledger account. Please use Cash, M-Pesa, Card or Bank Transfer.',
            ]);
        }

        $existingJournal = $accounting->findSourceJournal(
            CustomerAccountPayment::class,
            (int) $payment->id,
            'customer_account_payment_received'
        );

        if ($existingJournal) {
            return;
        }

        $receivingAccount = Account::query()
            ->where('code', $accountCode)
            ->where('is_active', true)
            ->first();

        $receivableAccount = Account::query()
            ->where('code', '1140')
            ->where('is_active', true)
            ->first();

        if (!$receivingAccount || !$receivableAccount) {
            throw ValidationException::withMessages([
                'payment_method' => 'The required payment or Accounts Receivable account is missing or inactive in the Chart of Accounts.',
            ]);
        }

        $amount = round((float) $payment->amount, 2);

        $accounting->record([
            'entry_date' => $payment->paid_at?->toDateString() ?? now()->toDateString(),
            'description' => sprintf(
                'Customer account repayment %s - %s',
                $payment->payment_number,
                $payment->customer?->full_name ?? 'Customer'
            ),
            'source_type' => CustomerAccountPayment::class,
            'source_id' => $payment->id,
            'event_key' => 'customer_account_payment_received',
            'metadata' => [
                'payment_number' => $payment->payment_number,
                'customer_id' => $payment->customer_id,
                'payment_method' => $payment->payment_method,
                'transaction_reference' => $payment->transaction_reference,
            ],
            'lines' => [
                [
                    'account_id' => $receivingAccount->id,
                    'debit' => $amount,
                    'credit' => 0,
                    'description' => 'Customer repayment received',
                ],
                [
                    'account_id' => $receivableAccount->id,
                    'debit' => 0,
                    'credit' => $amount,
                    'description' => 'Reduction of customer accounts receivable',
                ],
            ],
        ]);
    }

    public function show(CustomerAccountPayment $payment)
    {
        $payment->load([
            'customer',
            'receiver',
            'session',
            'allocations.sale.items',
        ]);

        return view('customer-account-payments.show', compact('payment'));
    }

    public function customer(PatientCustomer $customer)
    {
        $outstandingSales = $this->getOutstandingSalesQuery(
            (int) $customer->id
        )
            ->with('items')
            ->get();

        $payments = $customer->accountPayments()
            ->completed()
            ->with([
                'receiver',
                'allocations.sale',
            ])
            ->latest('paid_at')
            ->latest('id')
            ->paginate(15);

        $outstandingTotal = round(
            (float) $outstandingSales->sum('balance_due'),
            2
        );

        $totalPaid = round(
            (float) $customer->accountPayments()
                ->completed()
                ->sum('amount'),
            2
        );

        return view('customer-account-payments.customer', compact(
            'customer',
            'outstandingSales',
            'payments',
            'outstandingTotal',
            'totalPaid'
        ));
    }

    private function getOutstandingSalesQuery(int $customerId)
    {
        return PosSale::query()
            ->where('customer_id', $customerId)
            ->whereIn('sale_status', ['credit', 'completed'])
            ->where('balance_due', '>', 0)
            ->orderByRaw('COALESCE(sold_at, created_at) ASC')
            ->orderBy('id');
    }
}
