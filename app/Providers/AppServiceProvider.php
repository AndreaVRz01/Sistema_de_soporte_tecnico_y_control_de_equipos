<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public const MAX_DAILY_EMAIL_NOTIFICATIONS = 3;

    public const DAILY_DECAY_SECONDS = 86400;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureEmailRateLimiting();
    }

    /**
     * Limita el envío de notificaciones por correo a máximo 3 por día por cada dirección.
     */
    private function configureEmailRateLimiting(): void
    {
        RateLimiter::for('email-notifications', function (Request $request): Limit {
            $email = $this->resolveTargetEmail($request);

            if ($email !== null) {
                return Limit::perDay(self::MAX_DAILY_EMAIL_NOTIFICATIONS)
                    ->by('email:' . $email)
                    ->response(fn (Request $req, array $headers) => $this->tooManyEmailNotificationsResponse(
                        $req,
                        $headers,
                        'Se alcanzó el límite máximo de 3 notificaciones por día para esta dirección de correo. Inténtalo nuevamente mañana.'
                    ));
            }

            return Limit::perMinute(5)
                ->by('ip:' . $request->ip())
                ->response(fn (Request $req, array $headers) => $this->tooManyEmailNotificationsResponse(
                    $req,
                    $headers,
                    'Demasiados intentos en poco tiempo. Espera un minuto antes de volver a intentarlo.'
                ));
        });

        // Protección adicional a nivel de mailer (Gmail SMTP) para cualquier envío directo o notificación futura.
        Event::listen(MessageSending::class, function (MessageSending $event): bool {
            $recipients = collect(array_merge(
                $event->message->getTo(),
                $event->message->getCc(),
                $event->message->getBcc()
            ))
                ->map(fn ($address): string => mb_strtolower(trim($address->getAddress())))
                ->filter()
                ->unique()
                ->values();

            if ($recipients->isEmpty()) {
                return true;
            }

            foreach ($recipients as $recipientEmail) {
                $key = 'mail-daily-limit:' . $recipientEmail;

                if (RateLimiter::tooManyAttempts($key, self::MAX_DAILY_EMAIL_NOTIFICATIONS)) {
                    Log::warning('Envío de correo bloqueado por límite diario por dirección.', [
                        'email' => $recipientEmail,
                        'subject' => $event->message->getSubject(),
                    ]);

                    return false;
                }
            }

            foreach ($recipients as $recipientEmail) {
                RateLimiter::hit('mail-daily-limit:' . $recipientEmail, self::DAILY_DECAY_SECONDS);
            }

            return true;
        });
    }

    private function resolveTargetEmail(Request $request): ?string
    {
        $identifier = trim((string) ($request->input('recovery_identifier') ?? $request->input('email') ?? ''));

        if ($identifier === '') {
            return null;
        }

        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            return mb_strtolower($identifier);
        }

        $resolvedEmail = User::query()
            ->where('institutional_id', $identifier)
            ->value('email');

        return is_string($resolvedEmail) && trim($resolvedEmail) !== ''
            ? mb_strtolower(trim($resolvedEmail))
            : null;
    }

    private function tooManyEmailNotificationsResponse(Request $request, array $headers, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, $headers);
        }

        return response()->view('errors.429', [
            'message' => $message,
            'retryAfter' => $headers['Retry-After'] ?? null,
        ], 429, $headers);
    }
}
