<?php

namespace App\Notifications;

use App\Models\Sanction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SanctionApplied extends Notification
{
    use Queueable;

    public function __construct(
        private readonly Sanction $sanction,
        private readonly ?string $appliedByName = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $typeLabel = match ($this->sanction->sanction_type) {
            'suspension_temporal' => 'Suspensión temporal',
            'cobro_reparacion' => 'Cobro por daño o pérdida',
            'amonestacion_escrita' => 'Amonestación escrita',
            'bloqueo_definitivo' => 'Bloqueo definitivo',
            default => ucfirst(str_replace('_', ' ', (string) $this->sanction->sanction_type)),
        };

        return [
            'sanction_id' => $this->sanction->id,
            'sanction_type' => $this->sanction->sanction_type,
            'reason' => $this->sanction->reason,
            'start_date' => $this->sanction->start_date?->format('d/m/Y'),
            'end_date' => $this->sanction->end_date?->format('d/m/Y'),
            'applied_by' => $this->appliedByName ?? $this->sanction->appliedBy?->name,
            'message' => "Se te aplicó una sanción ({$typeLabel}): {$this->sanction->reason}",
        ];
    }
}
