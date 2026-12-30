<?php

namespace App\Providers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Notifications\Events\NotificationSent;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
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
        $this->configureLoginRateLimiting();
        $this->configureEmailRateLimiting();
        $this->configureNotificationActivityLogging();
    }

    public static function loginRateLimitKey(Request $request): string
    {
        $identifier = mb_strtolower(trim((string) $request->input('login', '')));

        return hash('sha256', $identifier . '|' . $request->ip());
    }

    public static function loginRateLimitCacheKey(Request $request): string
    {
        // ThrottleRequests hashes the limiter name concatenated with Limit::by() by default.
        return md5('login' . self::loginRateLimitKey($request));
    }

    private function configureLoginRateLimiting(): void
    {
        RateLimiter::for('login', function (Request $request): Limit {
            return Limit::perMinute(3)
                ->by(self::loginRateLimitKey($request))
                ->response(fn (Request $req, array $headers) => $this->tooManyLoginAttemptsResponse(
                    $req,
                    $headers,
                    'Has realizado demasiados intentos de inicio de sesión. Espera un minuto antes de volver a intentarlo.'
                ));
        });
    }

    /**
     * Registra automáticamente en la bitácora personal (activity_logs) todas las notificaciones
     * de base de datos recibidas por cualquier rol/perfil del sistema.
     */
    private function configureNotificationActivityLogging(): void
    {
        Event::listen(NotificationSent::class, function (NotificationSent $event): void {
            if ($event->channel !== 'database') {
                return;
            }

            $notifiable = $event->notifiable;
            if (!$notifiable instanceof User || !Schema::hasTable('activity_logs')) {
                return;
            }

            $payload = [];
            if (method_exists($event->notification, 'toArray')) {
                $raw = $event->notification->toArray($notifiable);
                if (is_array($raw)) {
                    $payload = $raw;
                }
            }

            $message = is_string($payload['message'] ?? null) && trim($payload['message']) !== ''
                ? trim($payload['message'])
                : 'Nueva notificación del sistema.';

            ActivityLog::create([
                'user_id' => $notifiable->id,
                'event' => 'notificacion.recibida',
                'subject_type' => $notifiable->getMorphClass(),
                'subject_id' => $notifiable->getKey(),
                'metadata' => [
                    'notification_class' => class_basename($event->notification),
                    'notification_id' => $event->notification->id ?? null,
                    'message' => $message,
                    'data' => $payload,
                    'sent_at' => now()->toIso8601String(),
                ],
            ]);
        });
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
            return response()->json([
                'message' => $message,
                'retry_after' => isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null,
            ], 429, $headers);
        }

        return response()->view('errors.429', [
            'message' => $message,
            'retryAfter' => $headers['Retry-After'] ?? null,
        ], 429, $headers);
    }

    private function tooManyLoginAttemptsResponse(Request $request, array $headers, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'retry_after' => isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null,
            ], 429, $headers);
        }

        return response()->view('errors.429', [
            'title' => 'Demasiados intentos de inicio de sesión',
            'message' => $message,
            'retryAfter' => $headers['Retry-After'] ?? null,
        ], 429, $headers);
    }
}
