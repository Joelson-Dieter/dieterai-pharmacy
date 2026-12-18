<?php

namespace App\Services;

use App\Models\ExpiryAlert;
use App\Models\InventoryBatch;
use App\Models\User;
use App\Notifications\ExpiryAlertNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ExpiryManagementService
{
    /**
     * Refresh expiry alerts for all eligible inventory batches.
     *
     * @return array<string, int>
     */
    public function refreshAlerts(): array
    {
        $today = Carbon::today();

        $summary = [
            'expired' => 0,
            'expiring_soon' => 0,
            'resolved' => 0,
        ];

        DB::transaction(function () use ($today, &$summary) {
            InventoryBatch::query()
                ->with('medicine')
                ->whereIn('status', ['active', 'quarantined'])
                ->where('available_quantity', '>', 0)
                ->orderBy('id')
                ->chunkById(100, function ($batches) use ($today, &$summary) {
                    foreach ($batches as $batch) {
                        $expiryDate = Carbon::parse($batch->expiry_date)
                            ->startOfDay();

                        $daysUntilExpiry = (int) $today->diffInDays(
                            $expiryDate,
                            false
                        );

                        if ($expiryDate->lt($today)) {
                            $this->synchroniseAlert(
                                $batch,
                                'expired',
                                $daysUntilExpiry
                            );

                            $summary['expired']++;

                            continue;
                        }

                        if ($daysUntilExpiry <= 90) {
                            $this->synchroniseAlert(
                                $batch,
                                'expiring_soon',
                                $daysUntilExpiry
                            );

                            $summary['expiring_soon']++;

                            continue;
                        }

                        $this->resolveIneligibleAlerts($batch);

                        $summary['resolved']++;
                    }
                });

            // Resolve alerts for batches that no longer have available stock
            // or are no longer in an eligible inventory status.
            ExpiryAlert::query()
                ->whereIn('status', ['open', 'acknowledged'])
                ->whereDoesntHave('inventoryBatch', function ($query) {
                    $query->whereIn('status', ['active', 'quarantined'])
                        ->where('available_quantity', '>', 0);
                })
                ->update([
                    'status' => 'resolved',
                    'resolved_at' => now(),
                    'resolved_by' => null,
                    'updated_at' => now(),
                ]);
        });

        return $summary;
    }

    /**
     * Create or refresh an alert for a batch.
     */
    private function synchroniseAlert(
        InventoryBatch $batch,
        string $alertType,
        int $daysUntilExpiry
    ): void {
        $alert = ExpiryAlert::query()
            ->where('inventory_batch_id', $batch->id)
            ->where('alert_type', $alertType)
            ->lockForUpdate()
            ->first();

        $stockValue = round(
            (float) $batch->available_quantity
                * (float) $batch->purchase_price,
            2
        );

        if (!$alert) {
            $alert = ExpiryAlert::create([
                'inventory_batch_id' => $batch->id,
                'alert_type' => $alertType,
                'expiry_date' => $batch->expiry_date,
                'days_until_expiry' => $daysUntilExpiry,
                'available_quantity' => $batch->available_quantity,
                'estimated_stock_value' => $stockValue,
                'status' => 'open',
                'alerted_at' => now(),
            ]);

            $this->sendExpiryNotification(
                $alert,
                $batch,
                $daysUntilExpiry
            );

            return;
        }

        $wasResolved = $alert->status === 'resolved';

        $alert->expiry_date = $batch->expiry_date;
        $alert->days_until_expiry = $daysUntilExpiry;
        $alert->available_quantity = $batch->available_quantity;
        $alert->estimated_stock_value = $stockValue;

        if ($wasResolved) {
            $alert->status = 'open';
            $alert->alerted_at = now();
            $alert->acknowledged_at = null;
            $alert->acknowledged_by = null;
            $alert->resolved_at = null;
            $alert->resolved_by = null;
        }

        $alert->save();

        // Only notify again when a previously resolved alert reopens.
        if ($wasResolved) {
            $this->sendExpiryNotification(
                $alert,
                $batch,
                $daysUntilExpiry
            );
        }
    }

    /**
     * Notify active users who have permission to view inventory.
     */
    private function sendExpiryNotification(
        ExpiryAlert $alert,
        InventoryBatch $batch,
        int $daysUntilExpiry
    ): void {
        $notification = new ExpiryAlertNotification(
            alertId: (int) $alert->id,
            alertType: $alert->alert_type,
            medicineName: $batch->medicine?->name ?? 'Unknown medicine',
            batchCode: $batch->batch_code
                ?: $batch->batch_number
                ?: 'Batch #' . $batch->id,
            expiryDate: Carbon::parse($batch->expiry_date)->format('d M Y'),
            daysUntilExpiry: $daysUntilExpiry,
            availableQuantity: (float) $batch->available_quantity
        );

        User::query()
            ->where('is_active', true)
            ->get()
            ->filter(fn (User $user) => $user->can('inventory.view'))
            ->each(function (User $user) use ($notification) {
                $user->notify($notification);
            });
    }

    /**
     * Resolve alerts for a batch that no longer meets the alert criteria.
     */
    private function resolveIneligibleAlerts(InventoryBatch $batch): void
    {
        ExpiryAlert::query()
            ->where('inventory_batch_id', $batch->id)
            ->whereIn('status', ['open', 'acknowledged'])
            ->update([
                'status' => 'resolved',
                'resolved_at' => now(),
                'resolved_by' => null,
                'updated_at' => now(),
            ]);
    }

    /**
     * Acknowledge an open expiry alert.
     */
    public function acknowledgeAlert(
        ExpiryAlert $alert,
        int $userId,
        ?string $notes = null
    ): ExpiryAlert {
        return DB::transaction(function () use ($alert, $userId, $notes) {
            $alert = ExpiryAlert::query()
                ->lockForUpdate()
                ->findOrFail($alert->id);

            if ($alert->status !== 'open') {
                throw new \InvalidArgumentException(
                    'Only open expiry alerts can be acknowledged.'
                );
            }

            $alert->status = 'acknowledged';
            $alert->acknowledged_at = now();
            $alert->acknowledged_by = $userId;

            if ($notes !== null) {
                $alert->notes = $notes;
            }

            $alert->save();

            return $alert->fresh([
                'inventoryBatch',
                'acknowledger',
            ]);
        });
    }

    /**
     * Resolve an expiry alert manually.
     */
    public function resolveAlert(
        ExpiryAlert $alert,
        int $userId,
        ?string $notes = null
    ): ExpiryAlert {
        return DB::transaction(function () use ($alert, $userId, $notes) {
            $alert = ExpiryAlert::query()
                ->lockForUpdate()
                ->findOrFail($alert->id);

            if (!in_array($alert->status, ['open', 'acknowledged'], true)) {
                throw new \InvalidArgumentException(
                    'This expiry alert cannot be resolved.'
                );
            }

            $alert->status = 'resolved';
            $alert->resolved_at = now();
            $alert->resolved_by = $userId;

            if ($notes !== null) {
                $alert->notes = $notes;
            }

            $alert->save();

            return $alert->fresh([
                'inventoryBatch',
                'resolver',
            ]);
        });
    }
}
