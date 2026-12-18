<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Medicine;
use App\Models\StockReceipt;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\SupplierInvoiceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class SupplierInvoiceService
{
    public function __construct(
        protected AccountingService $accountingService
    ) {
    }

    /*
    |--------------------------------------------------------------------------
    | Create Draft Invoice
    |--------------------------------------------------------------------------
    */

    public function createDraft(array $data, int $userId): SupplierInvoice
    {
        return DB::transaction(function () use ($data, $userId) {
            $supplier = $this->getActiveSupplier(
                (int) $data['supplier_id']
            );

            $this->validateSupplierInvoiceNumber(
                $supplier->id,
                $data['supplier_invoice_number']
            );

            $stockReceipt = $this->validateStockReceiptReference(
                $data['stock_receipt_id'] ?? null,
                $supplier->id
            );

            $invoice = SupplierInvoice::create([
                'invoice_number' => $this->generateInvoiceNumber(),
                'supplier_id' => $supplier->id,
                'supplier_invoice_number' => trim(
                    $data['supplier_invoice_number']
                ),
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'stock_receipt_id' => $stockReceipt?->id,
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'currency' => strtoupper($data['currency'] ?? 'KES'),
                'exchange_rate' => $data['exchange_rate'] ?? 1,
                'shipping_cost' => $data['shipping_cost'] ?? 0,
                'other_charges' => $data['other_charges'] ?? 0,
                'paid_amount' => 0,
                'balance_due' => 0,
                'status' => 'draft',
                'payment_status' => 'unpaid',
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            $this->replaceItems($invoice, $data['items'] ?? []);

            $invoice->recalculateTotals();

            return $invoice->fresh([
                'supplier',
                'stockReceipt',
                'items.medicine',
                'creator',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Update Draft Invoice
    |--------------------------------------------------------------------------
    */

    public function updateDraft(
        SupplierInvoice $invoice,
        array $data,
        int $userId
    ): SupplierInvoice {
        return DB::transaction(function () use ($invoice, $data, $userId) {
            $invoice = SupplierInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (!$invoice->canBeEdited()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only draft supplier invoices can be edited.',
                ]);
            }

            $supplier = $this->getActiveSupplier(
                (int) ($data['supplier_id'] ?? $invoice->supplier_id)
            );

            $supplierInvoiceNumber = trim(
                $data['supplier_invoice_number']
                    ?? $invoice->supplier_invoice_number
            );

            $this->validateSupplierInvoiceNumber(
                $supplier->id,
                $supplierInvoiceNumber,
                $invoice->id
            );

            $stockReceipt = $this->validateStockReceiptReference(
                $data['stock_receipt_id'] ?? null,
                $supplier->id
            );

            $invoice->fill([
                'supplier_id' => $supplier->id,
                'supplier_invoice_number' => $supplierInvoiceNumber,
                'invoice_date' => $data['invoice_date']
                    ?? $invoice->invoice_date,
                'due_date' => $data['due_date'] ?? null,
                'stock_receipt_id' => $stockReceipt?->id,
                'supplier_reference' => $data['supplier_reference'] ?? null,
                'currency' => strtoupper(
                    $data['currency'] ?? $invoice->currency
                ),
                'exchange_rate' => $data['exchange_rate']
                    ?? $invoice->exchange_rate,
                'shipping_cost' => $data['shipping_cost']
                    ?? $invoice->shipping_cost,
                'other_charges' => $data['other_charges']
                    ?? $invoice->other_charges,
                'description' => $data['description'] ?? null,
                'notes' => $data['notes'] ?? null,
                'internal_notes' => $data['internal_notes'] ?? null,
                'updated_by' => $userId,
            ]);

            $invoice->save();

            if (array_key_exists('items', $data)) {
                $this->replaceItems($invoice, $data['items']);
            }

            $invoice->recalculateTotals();

            return $invoice->fresh([
                'supplier',
                'stockReceipt',
                'items.medicine',
                'updater',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Submit Invoice For Approval
    |--------------------------------------------------------------------------
    */

    public function submit(
        SupplierInvoice $invoice,
        int $userId
    ): SupplierInvoice {
        return DB::transaction(function () use ($invoice, $userId) {
            $invoice = SupplierInvoice::query()
                ->lockForUpdate()
                ->with('items')
                ->findOrFail($invoice->id);

            if (!$invoice->canBeSubmitted()) {
                throw ValidationException::withMessages([
                    'invoice' => 'This invoice cannot be submitted. Ensure it is a draft containing at least one item.',
                ]);
            }

            $this->getActiveSupplier($invoice->supplier_id);

            $this->validateSupplierInvoiceNumber(
                $invoice->supplier_id,
                $invoice->supplier_invoice_number,
                $invoice->id
            );

            if ((float) $invoice->grand_total <= 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'The invoice total must be greater than zero.',
                ]);
            }

            if (!$invoice->items->contains(
                fn (SupplierInvoiceItem $item) => (float) $item->quantity > 0
            )) {
                throw ValidationException::withMessages([
                    'items' => 'The invoice must contain at least one item with a positive quantity.',
                ]);
            }

            $invoice->update([
                'status' => 'submitted',
                'submitted_at' => now(),
                'submitted_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $invoice->fresh([
                'supplier',
                'items',
                'submitter',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Approve Invoice And Record Accounts Payable
    |--------------------------------------------------------------------------
    */

    public function approve(
        SupplierInvoice $invoice,
        int $userId,
        ?string $approvalNotes = null
    ): SupplierInvoice {
        return DB::transaction(function () use (
            $invoice,
            $userId,
            $approvalNotes
        ) {
            $invoice = SupplierInvoice::query()
                ->lockForUpdate()
                ->with(['items', 'supplier'])
                ->findOrFail($invoice->id);

            if (!$invoice->canBeApproved()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only submitted invoices can be approved.',
                ]);
            }

            // Administrator may approve an invoice they personally submitted.
            // Other users cannot approve their own submitted invoices.
            if ((int) $invoice->submitted_by === $userId) {
                $user = User::query()->findOrFail($userId);

                if (!$user->hasRole('Administrator')) {
                    throw ValidationException::withMessages([
                        'invoice' => 'The person who submitted an invoice cannot approve the same invoice.',
                    ]);
                }
            }

            if ((float) $invoice->grand_total <= 0) {
                throw ValidationException::withMessages([
                    'invoice' => 'The invoice total must be greater than zero.',
                ]);
            }

            // Prevent a second journal from being created for this invoice.
            $existingJournal = $this->accountingService->findSourceJournal(
                SupplierInvoice::class,
                $invoice->id,
                'supplier_invoice_approved'
            );

            if ($existingJournal) {
                throw ValidationException::withMessages([
                    'invoice' => 'An accounting journal already exists for this supplier invoice. Please review the General Ledger before proceeding.',
                ]);
            }

            $invoice->update([
                'status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $userId,
                'approval_notes' => $approvalNotes,
                'updated_by' => $userId,
            ]);

            // Approval creates the liability, not additional stock.
            $this->recordInvoiceJournal($invoice);

            return $invoice->fresh([
                'supplier',
                'items',
                'submitter',
                'approver',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Supplier Invoice Accounting Journal
    |--------------------------------------------------------------------------
    */

    protected function recordInvoiceJournal(
        SupplierInvoice $invoice
    ): void {
        $invoice->loadMissing('items');

        $exchangeRate = (float) $invoice->exchange_rate;

        if ($exchangeRate <= 0) {
            throw ValidationException::withMessages([
                'exchange_rate' => 'The supplier invoice exchange rate must be greater than zero.',
            ]);
        }

        $inventoryNet = 0;
        $inventoryTax = 0;

        $miscellaneousNet = 0;
        $miscellaneousTax = 0;

        foreach ($invoice->items as $item) {
            $netAmount = round(
                max(
                    0,
                    (float) $item->line_subtotal
                    - (float) $item->discount_amount
                ),
                2
            );

            $taxAmount = round((float) $item->tax_amount, 2);

            if ($item->item_type === 'medicine') {
                $inventoryNet += $netAmount;
                $inventoryTax += $taxAmount;
            } else {
                // Both expense and charge lines use 6150 by agreement.
                $miscellaneousNet += $netAmount;
                $miscellaneousTax += $taxAmount;
            }
        }

        $shipping = round((float) $invoice->shipping_cost, 2);
        $otherCharges = round((float) $invoice->other_charges, 2);
        $totalTax = round((float) $invoice->tax_amount, 2);

        $vatInput = Account::query()
            ->where('code', '1170')
            ->where('is_active', true)
            ->first();

        $debits = [];

        if ($vatInput && $totalTax > 0) {
            // Recoverable VAT is separated when VAT Input is enabled.
            $this->addDebit(
                $debits,
                '1150',
                $inventoryNet,
                'Medicine inventory purchases'
            );

            $this->addDebit(
                $debits,
                '6150',
                $miscellaneousNet,
                'Supplier invoice expenses and charges'
            );

            $this->addDebit(
                $debits,
                '1170',
                $totalTax,
                'VAT input on supplier invoice'
            );
        } else {
            // When VAT Input is inactive, tax forms part of the cost.
            $this->addDebit(
                $debits,
                '1150',
                $inventoryNet + $inventoryTax,
                'Medicine inventory purchases including tax'
            );

            $this->addDebit(
                $debits,
                '6150',
                $miscellaneousNet + $miscellaneousTax,
                'Supplier invoice expenses and charges including tax'
            );
        }

        $this->addDebit(
            $debits,
            '6050',
            $shipping,
            'Supplier shipping and delivery charges'
        );

        $this->addDebit(
            $debits,
            '6150',
            $otherCharges,
            'Other supplier invoice charges'
        );

        $grandTotal = round((float) $invoice->grand_total, 2);

        $localDebits = round(
            array_sum(array_column($debits, 'amount')),
            2
        );

        // Keep the journal aligned with the invoice's authoritative total.
        $difference = round($grandTotal - $localDebits, 2);

        if (abs($difference) > 0.01) {
            throw ValidationException::withMessages([
                'invoice' => 'The supplier invoice line totals do not reconcile with the invoice grand total. Recalculate the invoice before approval.',
            ]);
        }

        if ($difference !== 0.0 && !empty($debits)) {
            $lastIndex = array_key_last($debits);
            $debits[$lastIndex]['amount'] = round(
                $debits[$lastIndex]['amount'] + $difference,
                2
            );
        }

        $lines = [];

        foreach ($debits as $debit) {
            $baseAmount = round(
                $debit['amount'] * $exchangeRate,
                2
            );

            if ($baseAmount <= 0) {
                continue;
            }

            $account = $this->getActiveAccount($debit['code']);

            $lines[] = [
                'account_id' => $account->id,
                'debit' => $baseAmount,
                'credit' => 0,
                'description' => $debit['description'],
            ];
        }

        $baseTotal = round($grandTotal * $exchangeRate, 2);

        if ($baseTotal <= 0) {
            throw ValidationException::withMessages([
                'invoice' => 'The supplier invoice must have a positive accounting value.',
            ]);
        }

        $payableAccount = $this->getActiveAccount('2110');

        $lines[] = [
            'account_id' => $payableAccount->id,
            'debit' => 0,
            'credit' => $baseTotal,
            'description' => 'Supplier liability - ' . $invoice->supplier_invoice_number,
        ];

        // Correct any one-cent conversion rounding difference.
        $debitTotal = round(
            array_sum(array_column($lines, 'debit')),
            2
        );

        $roundingDifference = round($baseTotal - $debitTotal, 2);

        if (abs($roundingDifference) > 0.01) {
            throw ValidationException::withMessages([
                'invoice' => 'The supplier invoice accounting lines are not balanced. Please review the invoice amounts and exchange rate.',
            ]);
        }

        if ($roundingDifference !== 0.0) {
            $debitIndex = count($lines) - 1;

            // Adjust the final debit line, never the Accounts Payable credit.
            $debitIndex--;

            if (
                isset($lines[$debitIndex])
                && ($lines[$debitIndex]['debit'] + $roundingDifference) > 0
            ) {
                $lines[$debitIndex]['debit'] = round(
                    $lines[$debitIndex]['debit'] + $roundingDifference,
                    2
                );
            } else {
                throw ValidationException::withMessages([
                    'invoice' => 'A currency rounding adjustment could not be applied safely.',
                ]);
            }
        }

        $this->accountingService->record([
            'entry_date' => $invoice->invoice_date->toDateString(),
            'description' => 'Supplier invoice approved: '
                . $invoice->invoice_number
                . ' - '
                . ($invoice->supplier?->name ?? 'Supplier'),
            'source_type' => SupplierInvoice::class,
            'source_id' => $invoice->id,
            'event_key' => 'supplier_invoice_approved',
            'metadata' => [
                'supplier_invoice_id' => $invoice->id,
                'supplier_id' => $invoice->supplier_id,
                'supplier_invoice_number' => $invoice->supplier_invoice_number,
                'currency' => $invoice->currency,
                'exchange_rate' => $exchangeRate,
                'invoice_total' => $grandTotal,
                'base_currency_total' => $baseTotal,
                'stock_receipt_id' => $invoice->stock_receipt_id,
            ],
            'lines' => $lines,
        ]);
    }

    protected function addDebit(
        array &$debits,
        string $accountCode,
        float $amount,
        string $description
    ): void {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            return;
        }

        $debits[] = [
            'code' => $accountCode,
            'amount' => $amount,
            'description' => $description,
        ];
    }

    protected function getActiveAccount(string $code): Account
    {
        $account = Account::query()
            ->where('code', $code)
            ->where('is_active', true)
            ->first();

        if (!$account) {
            throw ValidationException::withMessages([
                'accounting' => "The required accounting account {$code} is missing or inactive. Activate or configure it before approving this invoice.",
            ]);
        }

        return $account;
    }

    /*
    |--------------------------------------------------------------------------
    | Reject Invoice
    |--------------------------------------------------------------------------
    */

    public function reject(
        SupplierInvoice $invoice,
        int $userId,
        string $reason
    ): SupplierInvoice {
        return DB::transaction(function () use (
            $invoice,
            $userId,
            $reason
        ) {
            $invoice = SupplierInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (!$invoice->canBeRejected()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only submitted invoices can be rejected.',
                ]);
            }

            if ((int) $invoice->submitted_by === $userId) {
                $user = User::query()->findOrFail($userId);

                if (!$user->hasRole('Administrator')) {
                    throw ValidationException::withMessages([
                        'invoice' => 'The person who submitted an invoice cannot reject the same invoice.',
                    ]);
                }
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A rejection reason is required.',
                ]);
            }

            $invoice->update([
                'status' => 'rejected',
                'rejected_at' => now(),
                'rejected_by' => $userId,
                'rejection_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $invoice->fresh([
                'supplier',
                'items',
                'rejecter',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Cancel Invoice
    |--------------------------------------------------------------------------
    */

    public function cancel(
        SupplierInvoice $invoice,
        int $userId,
        string $reason
    ): SupplierInvoice {
        return DB::transaction(function () use (
            $invoice,
            $userId,
            $reason
        ) {
            $invoice = SupplierInvoice::query()
                ->lockForUpdate()
                ->findOrFail($invoice->id);

            if (!$invoice->canBeCancelled()) {
                throw ValidationException::withMessages([
                    'invoice' => 'Only draft or submitted invoices can be cancelled. Approved invoices require a separate financial reversal process.',
                ]);
            }

            $reason = trim($reason);

            if ($reason === '') {
                throw ValidationException::withMessages([
                    'reason' => 'A cancellation reason is required.',
                ]);
            }

            $invoice->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancelled_by' => $userId,
                'cancellation_reason' => $reason,
                'updated_by' => $userId,
            ]);

            return $invoice->fresh([
                'supplier',
                'items',
                'canceller',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Replace Invoice Items
    |--------------------------------------------------------------------------
    */

    protected function replaceItems(
        SupplierInvoice $invoice,
        array $items
    ): void {
        if (empty($items)) {
            throw ValidationException::withMessages([
                'items' => 'At least one invoice item is required.',
            ]);
        }

        $invoice->items()->delete();

        foreach (array_values($items) as $index => $itemData) {
            $itemType = $itemData['item_type'] ?? 'medicine';

            if (!in_array($itemType, ['medicine', 'charge', 'expense'], true)) {
                throw ValidationException::withMessages([
                    "items.{$index}.item_type" => 'Invalid invoice item type.',
                ]);
            }

            $medicine = null;

            if ($itemType === 'medicine') {
                if (empty($itemData['medicine_id'])) {
                    throw ValidationException::withMessages([
                        "items.{$index}.medicine_id" => 'Select a medicine for this invoice line.',
                    ]);
                }

                $medicine = Medicine::query()
                    ->find($itemData['medicine_id']);

                if (!$medicine) {
                    throw ValidationException::withMessages([
                        "items.{$index}.medicine_id" => 'The selected medicine does not exist.',
                    ]);
                }
            }

            if ($itemType !== 'medicine' && !empty($itemData['medicine_id'])) {
                throw ValidationException::withMessages([
                    "items.{$index}.medicine_id" => 'Non-medicine charges cannot reference a medicine.',
                ]);
            }

            $quantity = (float) ($itemData['quantity'] ?? 1);
            $unitPrice = (float) ($itemData['unit_price'] ?? 0);

            if ($quantity <= 0 || $unitPrice < 0) {
                throw ValidationException::withMessages([
                    "items.{$index}.quantity" => 'Quantity must be greater than zero and unit price cannot be negative.',
                ]);
            }

            $discountPercentage = (float) (
                $itemData['discount_percentage'] ?? 0
            );

            $taxRate = (float) ($itemData['tax_rate'] ?? 0);

            if ($discountPercentage < 0 || $discountPercentage > 100) {
                throw ValidationException::withMessages([
                    "items.{$index}.discount_percentage" => 'Discount must be between 0 and 100 percent.',
                ]);
            }

            if ($taxRate < 0 || $taxRate > 100) {
                throw ValidationException::withMessages([
                    "items.{$index}.tax_rate" => 'Tax rate must be between 0 and 100 percent.',
                ]);
            }

            $line = new SupplierInvoiceItem([
                'item_type' => $itemType,
                'medicine_id' => $medicine?->id,
                'medicine_code' => $medicine?->medicine_code
                    ?? ($itemData['medicine_code'] ?? null),
                'item_name' => $medicine?->name
                    ?? ($itemData['item_name'] ?? ''),
                'description' => $itemData['description'] ?? null,
                'strength' => $medicine?->strength
                    ?? ($itemData['strength'] ?? null),
                'unit' => $itemData['unit']
                    ?? $medicine?->base_unit,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'discount_percentage' => $discountPercentage,
                'tax_name' => $itemData['tax_name'] ?? null,
                'tax_rate' => $taxRate,
                'supplier_item_reference' => $itemData['supplier_item_reference'] ?? null,
                'sort_order' => $index,
                'notes' => $itemData['notes'] ?? null,
            ]);

            if (trim((string) $line->item_name) === '') {
                throw ValidationException::withMessages([
                    "items.{$index}.item_name" => 'An item name or description is required.',
                ]);
            }

            $line->calculateAmounts();

            $invoice->items()->save($line);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Supplier Validation
    |--------------------------------------------------------------------------
    */

    protected function getActiveSupplier(int $supplierId): Supplier
    {
        $supplier = Supplier::query()->find($supplierId);

        if (!$supplier || !$supplier->is_active) {
            throw ValidationException::withMessages([
                'supplier_id' => 'Select an existing active supplier.',
            ]);
        }

        return $supplier;
    }

    protected function validateSupplierInvoiceNumber(
        int $supplierId,
        string $supplierInvoiceNumber,
        ?int $ignoreInvoiceId = null
    ): void {
        $query = SupplierInvoice::query()
            ->where('supplier_id', $supplierId)
            ->where('supplier_invoice_number', trim($supplierInvoiceNumber));

        if ($ignoreInvoiceId) {
            $query->where('id', '!=', $ignoreInvoiceId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'supplier_invoice_number' => 'An invoice with this supplier invoice number already exists for this supplier.',
            ]);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Optional Goods Received Reference
    |--------------------------------------------------------------------------
    */

    protected function validateStockReceiptReference(
        mixed $stockReceiptId,
        int $supplierId
    ): ?StockReceipt {
        if (empty($stockReceiptId)) {
            return null;
        }

        $receipt = StockReceipt::query()->find($stockReceiptId);

        if (!$receipt) {
            throw ValidationException::withMessages([
                'stock_receipt_id' => 'The selected Goods Received Note does not exist.',
            ]);
        }

        if ((int) $receipt->supplier_id !== $supplierId) {
            throw ValidationException::withMessages([
                'stock_receipt_id' => 'The Goods Received Note must belong to the selected supplier.',
            ]);
        }

        if ($receipt->status !== 'confirmed') {
            throw ValidationException::withMessages([
                'stock_receipt_id' => 'Only confirmed Goods Received Notes can be referenced.',
            ]);
        }

        return $receipt;
    }

    /*
    |--------------------------------------------------------------------------
    | Invoice Number Generation
    |--------------------------------------------------------------------------
    */

    protected function generateInvoiceNumber(): string
    {
        do {
            $number = 'SINV-' . now()->format('Ymd') . '-'
                . strtoupper(substr((string) Str::ulid(), -8));
        } while (
            SupplierInvoice::withTrashed()
                ->where('invoice_number', $number)
                ->exists()
        );

        return $number;
    }
}
