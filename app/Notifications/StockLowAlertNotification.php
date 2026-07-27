<?php

namespace App\Notifications;

use App\Models\AlertThreshold;
use App\Models\Stock;
use App\Models\StockAlert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class StockLowAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public StockAlert $alert,
        public Stock $stock,
        public AlertThreshold $threshold
    ) {
        $this->queue = 'emails';
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $plantName = $this->stock->plantSize?->plant?->name ?? 'Planta desconocida';
        $sizeName  = $this->stock->plantSize?->size_name ?? '';
        $hqName    = $this->stock->headquarter?->name ?? 'Sede desconocida';
        $quantity  = $this->stock->sellable_quantity;
        $min       = $this->threshold->min_quantity;

        $severity = $this->calculateSeverity($quantity, $min);
        $subject  = "⚠ Alerta de Stock {$severity}: {$plantName}";

        return (new MailMessage)
            ->subject($subject)
            ->view('emails.stock-alert', [
                'alert'     => $this->alert,
                'stock'     => $this->stock,
                'threshold' => $this->threshold,
                'plantName' => $plantName,
                'sizeName'  => $sizeName,
                'hqName'    => $hqName,
                'quantity'  => $quantity,
                'min'       => $min,
                'severity'  => $severity,
                'user'      => $notifiable,
            ]);
    }

    private function calculateSeverity(int $quantity, int $min): string
    {
        if ($quantity === 0) {
            return 'Crítica';
        }
        if ($quantity <= $min / 2) {
            return 'Alta';
        }
        return 'Media';
    }

    public function toArray(object $notifiable): array
    {
        return [
            'alert_id'   => $this->alert->id,
            'stock_id'   => $this->stock->id,
            'quantity'   => $this->stock->sellable_quantity,
            'threshold'  => $this->threshold->min_quantity,
            'severity'   => $this->calculateSeverity($this->stock->sellable_quantity, $this->threshold->min_quantity),
        ];
    }
}
