<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class ExpiryAlertNotification extends Notification
{
    use Queueable;

    public function __construct(
        public int $alertId,
        public string $alertType,
        public string $medicineName,
        public string $batchCode,
        public string $expiryDate,
        public int $daysUntilExpiry,
        public float $availableQuantity
    ) {
    }

    /**
     * Deliver this notification through Laravel's database channel.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Store notification data for the notification dropdown.
     */
    public function toArray(object $notifiable): array
    {
        $expired = $this->alertType === 'expired';

        $title = $expired
            ? 'Expired medicine stock'
            : 'Medicine expiring soon';

        if ($expired) {
            $message = "{$this->medicineName} (Batch {$this->batchCode}) "
                . "has expired. Available quantity: "
                . number_format($this->availableQuantity, 3) . '.';
        } else {
            $message = "{$this->medicineName} (Batch {$this->batchCode}) "
                . "expires on {$this->expiryDate} "
                . "({$this->daysUntilExpiry} days remaining).";
        }

        return [
            'title' => $title,
            'message' => $message,
            'url' => route('expiry-management.show', $this->alertId),
            'alert_id' => $this->alertId,
            'alert_type' => $this->alertType,
            'medicine_name' => $this->medicineName,
            'batch_code' => $this->batchCode,
            'expiry_date' => $this->expiryDate,
            'days_until_expiry' => $this->daysUntilExpiry,
            'available_quantity' => $this->availableQuantity,
        ];
    }
}
