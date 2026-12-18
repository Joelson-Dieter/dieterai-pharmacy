<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\ExpensePayment;
use App\Services\ExpensePaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExpensePaymentController extends Controller
{
    public function create(Expense $expense): View|RedirectResponse
    {
        if (!$expense->isPosted()) {
            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', 'Payments can only be recorded against posted expenses.');
        }

        return view('expense-payments.create', compact('expense'));
    }

    public function store(Request $request, Expense $expense): RedirectResponse
    {
        if (!$expense->isPosted()) {
            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', 'Payments can only be recorded against posted expenses.');
        }

        $data = $this->validatePayment($request);

        $cashAmount = (float) ($data['amount'] ?? 0);
        $withholdingAmount = (float) ($data['withholding_tax_amount'] ?? 0);

        if ($cashAmount <= 0 && $withholdingAmount <= 0) {
            return back()
                ->withInput()
                ->withErrors([
                    'amount' => 'Enter a cash payment or withholding tax amount.',
                ]);
        }

        $payment = $expense->payments()->create([
            'payment_number' => $this->generatePaymentNumber(),
            'payment_date' => $data['payment_date'],
            'payment_method' => $data['payment_method'],
            'currency' => $expense->currency,
            'exchange_rate' => $expense->exchange_rate,
            'amount' => $cashAmount,
            'withholding_tax_amount' => $withholdingAmount,
            'payment_reference' => $data['payment_reference'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account_reference' => $data['bank_account_reference'] ?? null,
            'cheque_number' => $data['cheque_number'] ?? null,
            'cheque_date' => $data['cheque_date'] ?? null,
            'mpesa_transaction_code' => $data['mpesa_transaction_code'] ?? null,
            'card_reference' => $data['card_reference'] ?? null,
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
            'status' => 'draft',
            'created_by' => auth()->id(),
            'updated_by' => auth()->id(),
        ]);

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', "Payment {$payment->payment_number} was saved as a draft.");
    }

    public function edit(Expense $expense, ExpensePayment $payment): View|RedirectResponse
    {
        $this->ensurePaymentBelongsToExpense($expense, $payment);

        if (!$payment->canBeEdited()) {
            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', 'Only draft payments can be edited.');
        }

        return view('expense-payments.edit', compact('expense', 'payment'));
    }

    public function update(
        Request $request,
        Expense $expense,
        ExpensePayment $payment
    ): RedirectResponse {
        $this->ensurePaymentBelongsToExpense($expense, $payment);

        if (!$payment->canBeEdited()) {
            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', 'Only draft payments can be edited.');
        }

        $data = $this->validatePayment($request);

        $cashAmount = (float) ($data['amount'] ?? 0);
        $withholdingAmount = (float) ($data['withholding_tax_amount'] ?? 0);

        if ($cashAmount <= 0 && $withholdingAmount <= 0) {
            return back()
                ->withInput()
                ->withErrors([
                    'amount' => 'Enter a cash payment or withholding tax amount.',
                ]);
        }

        $payment->update([
            'payment_date' => $data['payment_date'],
            'payment_method' => $data['payment_method'],
            'amount' => $cashAmount,
            'withholding_tax_amount' => $withholdingAmount,
            'payment_reference' => $data['payment_reference'] ?? null,
            'bank_name' => $data['bank_name'] ?? null,
            'bank_account_reference' => $data['bank_account_reference'] ?? null,
            'cheque_number' => $data['cheque_number'] ?? null,
            'cheque_date' => $data['cheque_date'] ?? null,
            'mpesa_transaction_code' => $data['mpesa_transaction_code'] ?? null,
            'card_reference' => $data['card_reference'] ?? null,
            'description' => $data['description'] ?? null,
            'notes' => $data['notes'] ?? null,
            'internal_notes' => $data['internal_notes'] ?? null,
            'updated_by' => auth()->id(),
        ]);

        return redirect()
            ->route('expenses.show', $expense)
            ->with('success', 'Draft payment updated successfully.');
    }

    public function post(
        Expense $expense,
        ExpensePayment $payment,
        ExpensePaymentService $paymentService
    ): RedirectResponse {
        $this->ensurePaymentBelongsToExpense($expense, $payment);

        try {
            $paymentService->post($payment, auth()->id());

            return redirect()
                ->route('expenses.show', $expense)
                ->with('success', "Payment {$payment->payment_number} posted successfully.");
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', $exception->getMessage());
        }
    }

    public function void(
        Request $request,
        Expense $expense,
        ExpensePayment $payment,
        ExpensePaymentService $paymentService
    ): RedirectResponse {
        $this->ensurePaymentBelongsToExpense($expense, $payment);

        $data = $request->validate([
            'void_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        try {
            $paymentService->void(
                $payment,
                $data['void_reason'],
                auth()->id()
            );

            return redirect()
                ->route('expenses.show', $expense)
                ->with('success', "Payment {$payment->payment_number} was voided.");
        } catch (\Throwable $exception) {
            report($exception);

            return redirect()
                ->route('expenses.show', $expense)
                ->with('error', $exception->getMessage());
        }
    }

    private function validatePayment(Request $request): array
    {
        return $request->validate([
            'payment_date' => ['required', 'date'],
            'payment_method' => [
                'required',
                'in:cash,bank_transfer,mpesa,cheque,card',
            ],

            'amount' => ['nullable', 'numeric', 'min:0'],
            'withholding_tax_amount' => ['nullable', 'numeric', 'min:0'],

            'payment_reference' => ['nullable', 'string', 'max:100'],
            'bank_name' => ['nullable', 'string', 'max:150'],
            'bank_account_reference' => ['nullable', 'string', 'max:100'],
            'cheque_number' => ['nullable', 'string', 'max:100'],
            'cheque_date' => ['nullable', 'date'],
            'mpesa_transaction_code' => ['nullable', 'string', 'max:100'],
            'card_reference' => ['nullable', 'string', 'max:100'],

            'description' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'internal_notes' => ['nullable', 'string', 'max:2000'],
        ]);
    }

    private function generatePaymentNumber(): string
    {
        do {
            $number = 'EPM-' . now()->format('Ymd') . '-' . Str::upper(Str::random(6));
        } while (ExpensePayment::where('payment_number', $number)->exists());

        return $number;
    }

    private function ensurePaymentBelongsToExpense(
        Expense $expense,
        ExpensePayment $payment
    ): void {
        abort_unless(
            (int) $payment->expense_id === (int) $expense->id,
            404
        );
    }
}
