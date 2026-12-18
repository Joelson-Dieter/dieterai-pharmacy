<?php

namespace App\Services;

use App\Models\PosCashMovement;
use App\Models\PosRegister;
use App\Models\PosSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class PosSessionService
{
    /*
    |--------------------------------------------------------------------------
    | Open Cashier Session
    |--------------------------------------------------------------------------
    */

    public function openSession(
        int $registerId,
        int $userId,
        float $openingFloat,
        ?string $openingNotes = null
    ): PosSession {
        if ($openingFloat < 0) {
            throw ValidationException::withMessages([
                'opening_float' => 'Opening float cannot be negative.',
            ]);
        }

        return DB::transaction(function () use (
            $registerId,
            $userId,
            $openingFloat,
            $openingNotes
        ) {
            /*
             * Lock the register to prevent two cashiers
             * opening sessions simultaneously.
             */
            $register = PosRegister::query()
                ->lockForUpdate()
                ->findOrFail($registerId);

            if (! $register->is_active) {
                throw ValidationException::withMessages([
                    'register_id' => 'This POS register is inactive.',
                ]);
            }

            $existingSession = PosSession::query()
                ->where('pos_register_id', $register->id)
                ->where('status', 'open')
                ->lockForUpdate()
                ->exists();

            if ($existingSession) {
                throw ValidationException::withMessages([
                    'register_id' => 'This register already has an open cashier session.',
                ]);
            }

            return PosSession::create([
                'pos_register_id' => $register->id,
                'status' => 'open',
                'opening_float' => round($openingFloat, 2),
                'opened_at' => now(),
                'opened_by' => $userId,
                'opening_notes' => $openingNotes,
                'cash_sales_total' => 0,
                'cash_refunds_total' => 0,
                'cash_in_total' => 0,
                'cash_out_total' => 0,
                'expected_cash' => null,
                'actual_cash' => null,
                'cash_variance' => null,
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Record Cash Movement
    |--------------------------------------------------------------------------
    */

    public function recordCashMovement(
        int $sessionId,
        int $userId,
        string $movementType,
        float $amount,
        ?string $reference = null,
        ?string $description = null
    ): PosCashMovement {
        if (! in_array($movementType, ['cash_in', 'cash_out'], true)) {
            throw ValidationException::withMessages([
                'movement_type' => 'Select a valid cash movement type.',
            ]);
        }

        if (! is_finite($amount) || $amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The cash movement amount must be greater than zero.',
            ]);
        }

        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The cash movement amount must be at least KSh 0.01.',
            ]);
        }

        return DB::transaction(function () use (
            $sessionId,
            $userId,
            $movementType,
            $amount,
            $reference,
            $description
        ) {
            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sessionId);

            if (! $session->isOpen()) {
                throw ValidationException::withMessages([
                    'session' => 'Cash movements can only be recorded against an open session.',
                ]);
            }

            $movement = PosCashMovement::create([
                'pos_session_id' => $session->id,
                'movement_type' => $movementType,
                'amount' => $amount,
                'reference' => $reference,
                'description' => $description,
                'movement_date' => now(),
                'performed_by' => $userId,
                'created_by' => $userId,
            ]);

            if ($movementType === 'cash_in') {
                $session->cash_in_total = round(
                    (float) $session->cash_in_total + $amount,
                    2
                );
            } else {
                $session->cash_out_total = round(
                    (float) $session->cash_out_total + $amount,
                    2
                );
            }

            $session->expected_cash = $session->calculateExpectedCash();

            $session->save();

            return $movement->fresh([
                'session',
                'performer',
                'creator',
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Close Cashier Session
    |--------------------------------------------------------------------------
    */

    public function closeSession(
        int $sessionId,
        int $userId,
        float $actualCash,
        ?string $closingNotes = null
    ): PosSession {
        if (! is_finite($actualCash) || $actualCash < 0) {
            throw ValidationException::withMessages([
                'actual_cash' => 'Actual cash counted cannot be negative.',
            ]);
        }

        $actualCash = round($actualCash, 2);

        return DB::transaction(function () use (
            $sessionId,
            $userId,
            $actualCash,
            $closingNotes
        ) {
            $session = PosSession::query()
                ->lockForUpdate()
                ->findOrFail($sessionId);

            if (! $session->isOpen()) {
                throw ValidationException::withMessages([
                    'session' => 'This cashier session is already closed.',
                ]);
            }

            /*
             * Sales and refunds will be integrated here
             * when the Sales and POS transaction workflow
             * is implemented.
             *
             * Their totals must represent actual cash
             * payments and cash refunds, not all payment
             * methods combined.
             */

            $expectedCash = $session->calculateExpectedCash();

            $variance = round($actualCash - $expectedCash, 2);

            $session->forceFill([
                'expected_cash' => $expectedCash,
                'actual_cash' => $actualCash,
                'cash_variance' => $variance,
                'closed_at' => now(),
                'closed_by' => $userId,
                'closing_notes' => $closingNotes,
                'status' => 'closed',
            ])->save();

            return $session->fresh([
                'register',
                'opener',
                'closer',
                'cashMovements.performer',
            ]);
        }, 3);
    }

    /*
    |--------------------------------------------------------------------------
    | Get Active Register Session
    |--------------------------------------------------------------------------
    */

    public function getOpenSession(int $registerId): ?PosSession
    {
        return PosSession::query()
            ->with([
                'register',
                'opener',
                'cashMovements.performer',
            ])
            ->where('pos_register_id', $registerId)
            ->where('status', 'open')
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | Get Cashier's Open Sessions
    |--------------------------------------------------------------------------
    */

    public function getCashierOpenSessions(int $userId)
    {
        return PosSession::query()
            ->with('register')
            ->where('opened_by', $userId)
            ->where('status', 'open')
            ->latest('opened_at')
            ->get();
    }
}
