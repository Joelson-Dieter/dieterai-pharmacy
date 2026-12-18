<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\RecurringExpense;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RecurringExpenseService
{
    public function __construct(
        protected ExpenseService $expenseService
    ) {
    }

    /**
     * Create a recurring expense template.
     */
    public function create(array $data, ?int $userId = null): RecurringExpense
    {
        return DB::transaction(function () use ($data, $userId) {
            $startDate = Carbon::parse($data['start_date'])->startOfDay();

            $recurring = RecurringExpense::create([
                ...$data,
                'recurring_number' => $this->generateRecurringNumber(),
                'next_generation_date' => $startDate->toDateString(),
                'interval_count' => max(1, (int) ($data['interval_count'] ?? 1)),
                'payment_due_days' => max(0, (int) ($data['payment_due_days'] ?? 0)),
                'status' => 'active',
                'generation_count' => 0,
                'created_by' => $userId,
                'updated_by' => $userId,
            ]);

            return $recurring;
        });
    }

    /**
     * Update an existing recurring expense template.
     */
    public function update(
        RecurringExpense $recurring,
        array $data,
        ?int $userId = null
    ): RecurringExpense {
        return DB::transaction(function () use ($recurring, $data, $userId) {
            $recurring = RecurringExpense::query()
                ->lockForUpdate()
                ->findOrFail($recurring->id);

            if (!$recurring->canBeEdited()) {
                throw ValidationException::withMessages([
                    'recurring_expense' => 'This recurring expense can no longer be edited.',
                ]);
            }

            $oldStartDate = $recurring->start_date->toDateString();
            $newStartDate = Carbon::parse($data['start_date'])->toDateString();

            $update = [
                ...$data,
                'interval_count' => max(1, (int) ($data['interval_count'] ?? 1)),
                'payment_due_days' => max(0, (int) ($data['payment_due_days'] ?? 0)),
                'updated_by' => $userId,
            ];

            /*
             * Only reset the next generation date when the start date
             * changes and no expense has previously been generated.
             */
            if (
                $oldStartDate !== $newStartDate
                && (int) $recurring->generation_count === 0
            ) {
                $update['next_generation_date'] = $newStartDate;
            }

            if (
                !empty($data['end_date'])
                && Carbon::parse($data['end_date'])->lt($newStartDate)
            ) {
                throw ValidationException::withMessages([
                    'end_date' => 'The end date cannot be before the start date.',
                ]);
            }

            $recurring->update($update);

            return $recurring->fresh();
        });
    }

    /**
     * Generate all currently due expenses for a recurring template.
     *
     * Each generated expense is saved as a DRAFT.
     */
    public function generateDue(
        RecurringExpense $recurring,
        ?int $userId = null
    ): array {
        return DB::transaction(function () use ($recurring, $userId) {
            $recurring = RecurringExpense::query()
                ->lockForUpdate()
                ->findOrFail($recurring->id);

            if (!$recurring->isActive()) {
                throw ValidationException::withMessages([
                    'recurring_expense' => 'Only active recurring expenses can generate expenses.',
                ]);
            }

            $generatedExpenses = [];
            $maximumGenerations = 500;

            while ($recurring->isDueForGeneration()) {
                if (count($generatedExpenses) >= $maximumGenerations) {
                    throw ValidationException::withMessages([
                        'recurring_expense' => 'Generation limit reached. Please run generation again.',
                    ]);
                }

                $scheduledDate = $recurring->next_generation_date->copy();

                /*
                 * Recheck the end date before generating.
                 */
                if (
                    $recurring->end_date
                    && $scheduledDate->gt($recurring->end_date)
                ) {
                    $recurring->update([
                        'status' => 'completed',
                        'completed_at' => now(),
                    ]);

                    break;
                }

                $dueDate = $scheduledDate->copy()
                    ->addDays((int) $recurring->payment_due_days);

                /*
                 * Use the existing ExpenseService so the normal
                 * expense calculations and validation remain consistent.
                 */
                $expense = $this->expenseService->createDraft([
                    'expense_date' => $scheduledDate->toDateString(),
                    'due_date' => $dueDate->toDateString(),
                    'expense_category_id' => $recurring->expense_category_id,
                    'supplier_id' => $recurring->supplier_id,
                    'payee_name' => $recurring->payee_name,
                    'payee_type' => $recurring->payee_type,
                    'description' => $recurring->description,
                    'reference_number' => $recurring->reference_number,
                    'notes' => $recurring->notes,
                    'internal_notes' => $recurring->internal_notes,
                    'currency' => $recurring->currency,
                    'exchange_rate' => $recurring->exchange_rate,
                    'subtotal' => $recurring->subtotal,
                    'discount_amount' => $recurring->discount_amount,
                    'vat_rate' => $recurring->vat_rate,
                    'withholding_tax_rate' => $recurring->withholding_tax_rate,
                ], $userId);

                $expense->update([
                    'recurring_expense_id' => $recurring->id,
                ]);

                $generatedExpenses[] = $expense->fresh();

                $nextDate = $recurring->calculateNextGenerationDate(
                    $scheduledDate
                );

                $recurring->generation_count++;
                $recurring->last_generated_at = now();

                if (
                    $recurring->end_date
                    && $nextDate->gt($recurring->end_date)
                ) {
                    $recurring->status = 'completed';
                    $recurring->completed_at = now();
                } else {
                    $recurring->next_generation_date = $nextDate->toDateString();
                }

                $recurring->save();
            }

            return [
                'generated' => count($generatedExpenses),
                'expenses' => $generatedExpenses,
                'recurring_expense' => $recurring->fresh(),
            ];
        });
    }

    /**
     * Pause a recurring expense.
     */
    public function pause(
        RecurringExpense $recurring,
        ?int $userId = null
    ): RecurringExpense {
        return DB::transaction(function () use ($recurring, $userId) {
            $recurring = RecurringExpense::query()
                ->lockForUpdate()
                ->findOrFail($recurring->id);

            if (!$recurring->isActive()) {
                throw ValidationException::withMessages([
                    'recurring_expense' => 'Only active recurring expenses can be paused.',
                ]);
            }

            $recurring->update([
                'status' => 'paused',
                'paused_at' => now(),
                'updated_by' => $userId,
            ]);

            return $recurring->fresh();
        });
    }

    /**
     * Resume a paused recurring expense.
     */
    public function resume(
        RecurringExpense $recurring,
        ?int $userId = null
    ): RecurringExpense {
        return DB::transaction(function () use ($recurring, $userId) {
            $recurring = RecurringExpense::query()
                ->lockForUpdate()
                ->findOrFail($recurring->id);

            if (!$recurring->isPaused()) {
                throw ValidationException::withMessages([
                    'recurring_expense' => 'Only paused recurring expenses can be resumed.',
                ]);
            }

            if (
                $recurring->end_date
                && $recurring->next_generation_date->gt($recurring->end_date)
            ) {
                $recurring->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'updated_by' => $userId,
                ]);

                return $recurring->fresh();
            }

            $recurring->update([
                'status' => 'active',
                'paused_at' => null,
                'completed_at' => null,
                'updated_by' => $userId,
            ]);

            return $recurring->fresh();
        });
    }

    /**
     * Complete a recurring expense manually.
     */
    public function complete(
        RecurringExpense $recurring,
        ?int $userId = null
    ): RecurringExpense {
        return DB::transaction(function () use ($recurring, $userId) {
            $recurring = RecurringExpense::query()
                ->lockForUpdate()
                ->findOrFail($recurring->id);

            if ($recurring->isCompleted()) {
                return $recurring;
            }

            $recurring->update([
                'status' => 'completed',
                'completed_at' => now(),
                'updated_by' => $userId,
            ]);

            return $recurring->fresh();
        });
    }

    /**
     * Generate a unique recurring expense reference.
     */
    protected function generateRecurringNumber(): string
    {
        do {
            $number = 'REC-' . now()->format('Ymd') . '-' .
                strtoupper(Str::random(5));
        } while (
            RecurringExpense::where('recurring_number', $number)->exists()
        );

        return $number;
    }
}
