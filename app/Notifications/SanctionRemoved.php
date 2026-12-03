<?php

namespace App\Notifications;

use App\Models\Sanction;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class SanctionRemoved extends Notification
{
    use Queueable;

    public function __construct(
        private readonly ?Sanction $sanction = null,
        private readonly ?string $removedByName = null,
        private readonly ?string $resolutionNotes = null,
        private readonly ?int $remainingWarningsCount = null,
        private readonly bool $accountUnlocked = false,
        private readonly int $resolvedCount = 1
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $max = Sanction::MAX_WARNINGS;
        $notes = trim((string) ($this->resolutionNotes ?? ''));
        $notesSuffix = $notes !== '' ? " Motivo: {$notes}" : '';

        if ($this->sanction === null) {
            $message = "Se retiraron {$this->resolvedCount} amonestación(es)/sanción(es) activa(s) y tu cuenta fue desbloqueada. Tu contador de advertencias se reinició a 0/{$max}.{$notesSuffix}";

            return [
                'sanction_id' => null,
                'sanction_type' => 'desbloqueo',
                'removed_by' => $this->removedByName,
                'resolution_notes' => $notes !== '' ? $notes : null,
                'remaining_warnings_count' => 0,
                'account_unlocked' => true,
                'resolved_count' => $this->resolvedCount,
                'message' => $message,
            ];
        }

        $typeLabel = $this->sanction->typeLabel();
        $remaining = $this->remainingWarningsCount ?? 0;
        $unlockSuffix = $this->accountUnlocked ? ' Tu cuenta volvió a quedar habilitada para préstamos.' : '';
        $message = "Se retiró una amonestación ({$typeLabel}) de tu cuenta. Advertencias activas actuales: {$remaining}/{$max}.{$unlockSuffix}{$notesSuffix}";

        return [
            'sanction_id' => $this->sanction->id,
            'sanction_type' => $this->sanction->sanction_type,
            'status' => $this->sanction->status,
            'removed_by' => $this->removedByName,
            'resolution_notes' => $notes !== '' ? $notes : null,
            'remaining_warnings_count' => $remaining,
            'account_unlocked' => $this->accountUnlocked,
            'message' => $message,
        ];
    }
}
