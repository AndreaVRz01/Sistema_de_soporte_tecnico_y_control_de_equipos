<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationStatusNotification extends Notification
{
    use Queueable;

    public function __construct(
        private readonly string $registrationStatus,
        private readonly ?string $rejectionReason = null
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $message = (new MailMessage())
            ->subject(match ($this->registrationStatus) {
                'approved' => 'Tu cuenta SIGA está aprobada',
                'rejected' => 'Actualización de tu solicitud SIGA',
                default => 'Información sobre tu solicitud SIGA',
            })
            ->greeting("Hola {$notifiable->name},");

        if ($this->registrationStatus === 'approved') {
            $message->line('Tu cuenta fue aprobada y ya puedes iniciar sesión en SIGA.');
        } elseif ($this->registrationStatus === 'rejected') {
            $message->line('Tu solicitud de registro no fue aprobada.');
            if ($this->rejectionReason) {
                $message->line("Motivo: {$this->rejectionReason}");
            }
        } else {
            $message->line('Tu solicitud sigue pendiente de revisión por el personal autorizado.');
        }

        return $message
            ->action('Ir a SIGA', route('login'))
            ->line('Si necesitas ayuda, contacta al área de soporte de tu institución.');
    }
}
