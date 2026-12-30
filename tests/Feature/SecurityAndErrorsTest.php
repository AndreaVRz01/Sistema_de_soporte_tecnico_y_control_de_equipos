<?php

use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Validation\ValidationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

beforeEach(function (): void {
    Route::get('/_test/errors/{status}', function (string $status) {
        if ((int) $status === 500) {
            throw new RuntimeException('detalle interno confidencial');
        }

        abort((int) $status, 'detalle interno confidencial', (int) $status === 429 ? ['Retry-After' => '19'] : []);
    });

    Route::get('/_test/validation', function () {
        throw ValidationException::withMessages([
            'correo' => 'El correo no es válido.',
        ]);
    });
});

it('renderiza páginas web seguras para errores HTTP sin exponer detalles internos', function (): void {
    foreach ([403, 404, 419, 422, 500] as $status) {
        $response = $this->get("/_test/errors/{$status}")
            ->assertStatus($status)
            ->assertSee((string) $status);

        if ($status === 500) {
            $response->assertDontSee('detalle interno confidencial');
        }
    }
});

it('devuelve errores JSON con el estado y formato correspondiente', function (): void {
    $this->getJson('/_test/errors/403')
        ->assertForbidden()
        ->assertJson(['message' => 'No tienes permiso para acceder a este recurso.']);

    foreach ([404, 419, 500] as $status) {
        $this->getJson("/_test/errors/{$status}")
            ->assertStatus($status)
            ->assertJsonStructure(['message'])
            ->assertDontSee('detalle interno confidencial');
    }

    $this->getJson('/_test/errors/429')
        ->assertStatus(429)
        ->assertHeader('Retry-After', '19')
        ->assertJson([
            'message' => 'Se alcanzó el límite de solicitudes. Espera antes de volver a intentarlo.',
            'retry_after' => 19,
        ]);

    $this->getJson('/_test/validation')
        ->assertUnprocessable()
        ->assertJsonPath('errors.correo.0', 'El correo no es válido.');
});

it('aplica los encabezados de seguridad y solo agrega HSTS en HTTPS', function (): void {
    $this->get(route('login'))
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeader('Content-Security-Policy')
        ->assertHeaderMissing('Strict-Transport-Security');

    $secureRequest = Request::create('https://localhost/login');
    $secureResponse = app(SecurityHeadersMiddleware::class)->apply($secureRequest, response(''));

    expect($secureResponse->headers->get('Strict-Transport-Security'))
        ->toBe('max-age=31536000');
});
