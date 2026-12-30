<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies();
        $middleware->web(append: [SecurityHeadersMiddleware::class]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $exception, Request $request) {
            if ($exception instanceof HttpResponseException || $exception instanceof AuthenticationException) {
                return null;
            }

            if ($exception instanceof ValidationException) {
                if (!$request->expectsJson()) {
                    return null;
                }

                return response()->json([
                    'message' => 'Los datos enviados no son válidos.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            $status = $exception instanceof HttpExceptionInterface
                ? $exception->getStatusCode()
                : 500;

            if (!in_array($status, [403, 404, 419, 422, 429, 500], true)) {
                return null;
            }

            $messages = [
                403 => 'No tienes permiso para acceder a este recurso.',
                404 => 'No encontramos la página o el recurso solicitado.',
                419 => 'La sesión expiró o el token de seguridad dejó de ser válido.',
                422 => 'Los datos enviados no son válidos. Revísalos e inténtalo de nuevo.',
                429 => 'Se alcanzó el límite de solicitudes. Espera antes de volver a intentarlo.',
                500 => 'Ocurrió un error interno. Inténtalo de nuevo más tarde.',
            ];
            $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];
            $message = $messages[$status];

            if ($request->expectsJson()) {
                $payload = ['message' => $message];

                if ($status === 429) {
                    $payload['retry_after'] = isset($headers['Retry-After']) ? (int) $headers['Retry-After'] : null;
                }

                return response()->json($payload, $status, $headers);
            }

            return response()->view("errors.{$status}", [
                'message' => $message,
                'retryAfter' => $headers['Retry-After'] ?? null,
            ], $status, $headers);
        });

        $exceptions->respond(function (Response $response, \Throwable $exception, Request $request): Response {
            return app(SecurityHeadersMiddleware::class)->apply($request, $response);
        });
    })->create();
