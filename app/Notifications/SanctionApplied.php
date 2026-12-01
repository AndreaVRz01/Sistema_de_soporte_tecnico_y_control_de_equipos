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
        private readonly ?string $appliedByName = null,
        private readonly ?int $activeWarningsCount = null,
        private readonly bool $accountBlocked = false
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $typeLabel = $this->sanction->typeLabel();
        $max = Sanction::MAX_WARNINGS;

        if ($this->sanction->isDirectBlock()) {
            $message = "Tu cuenta fue bloqueada de forma directa ({$typeLabel}): {$this->sanction->reason}";
        } elseif ($this->accountBlocked) {
            $count = $this->activeWarningsCount ?? $max;
            $message = "Alcanzaste {$count}/{$max} advertencias y tu cuenta fue bloqueada automáticamente. Motivo: {$this->sanction->reason}";
        } elseif ($this->activeWarningsCount !== null) {
            $message = "Recibiste una advertencia ({$this->activeWarningsCount}/{$max}): {$this->sanction->reason}. Al llegar a {$max} advertencias tu cuenta se bloqueará automáticamente.";
        } else {
            $message = "Se te aplicó una sanción ({$typeLabel}): {$this->sanction->reason}";
        }

        return [
            'sanction_id' => $this->sanction->id,
            'sanction_type' => $this->sanction->sanction_type,
            'reason' => $this->sanction->reason,
            'start_date' => $this->sanction->start_date?->format('d/m/Y'),
            'end_date' => $this->sanction->end_date?->format('d/m/Y'),
            'applied_by' => $this->appliedByName ?? $this->sanction->appliedBy?->name,
            'active_warnings_count' => $this->activeWarningsCount,
            'account_blocked' => $this->accountBlocked,
            'message' => $message,
        ];
    }
}
