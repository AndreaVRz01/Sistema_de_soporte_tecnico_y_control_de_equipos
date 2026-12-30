<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;

uses(RefreshDatabase::class);

it('permite hasta 3 solicitudes de recuperación al día por dirección de correo y bloquea la cuarta', function (): void {
    Notification::fake();

    $user = User::factory()->create([
        'email' => 'limite@example.test',
        'institutional_id' => 'ALU-LIM-001',
    ]);

    for ($i = 1; $i <= 3; $i++) {
        $this->post(route('password.token'), ['recovery_identifier' => $user->email])
            ->assertRedirect()
            ->assertSessionHas('token_sent');
    }

    $this->post(route('password.token'), ['recovery_identifier' => $user->email])
        ->assertStatus(429)
        ->assertSee('Se alcanzó el límite máximo de 3 notificaciones por día');
});

it('comparte el límite diario aunque se alterne mayúsculas o matrícula del mismo usuario', function (): void {
    Notification::fake();

    User::factory()->create([
        'email' => 'usuario.unico@example.test',
        'institutional_id' => 'ALU-UNICO-01',
    ]);

    $this->post(route('password.token'), ['recovery_identifier' => 'usuario.unico@example.test'])
        ->assertRedirect();

    $this->post(route('password.token'), ['recovery_identifier' => 'USUARIO.UNICO@EXAMPLE.TEST'])
        ->assertRedirect();

    $this->post(route('password.token'), ['recovery_identifier' => 'ALU-UNICO-01'])
        ->assertRedirect();

    $this->post(route('password.token'), ['recovery_identifier' => 'ALU-UNICO-01'])
        ->assertStatus(429);
});

it('aplica el límite de 3 notificaciones al día de forma independiente por cada correo', function (): void {
    Notification::fake();

    $first = User::factory()->create(['email' => 'primero@example.test']);
    $second = User::factory()->create(['email' => 'segundo@example.test']);

    for ($i = 1; $i <= 3; $i++) {
        $this->post(route('password.token'), ['recovery_identifier' => $first->email])
            ->assertRedirect();
    }

    $this->post(route('password.token'), ['recovery_identifier' => $first->email])
        ->assertStatus(429);

    for ($i = 1; $i <= 3; $i++) {
        $this->post(route('password.token'), ['recovery_identifier' => $second->email])
            ->assertRedirect()
            ->assertSessionHas('token_sent');
    }

    $this->post(route('password.token'), ['recovery_identifier' => $second->email])
        ->assertStatus(429);
});

it('restablece el límite diario por correo después de 24 horas', function (): void {
    Notification::fake();

    $user = User::factory()->create(['email' => 'reinicio@example.test']);

    for ($i = 1; $i <= 3; $i++) {
        $this->post(route('password.token'), ['recovery_identifier' => $user->email])
            ->assertRedirect();
    }

    $this->post(route('password.token'), ['recovery_identifier' => $user->email])
        ->assertStatus(429);

    $this->travel(25)->hours();

    $this->post(route('password.token'), ['recovery_identifier' => $user->email])
        ->assertRedirect()
        ->assertSessionHas('token_sent');
});

it('bloquea a nivel de mailer el cuarto envío diario a la misma dirección de correo', function (): void {
    $sentCount = 0;

    $sendRaw = function (string $to) use (&$sentCount): void {
        $sent = Mail::raw('Notificación de prueba SIGA', function ($message) use ($to): void {
            $message->to($to)->subject('Prueba SIGA');
        });

        if ($sent !== null) {
            $sentCount++;
        }
    };

    for ($i = 1; $i <= 4; $i++) {
        $sendRaw('correo.directo@example.test');
    }

    $sendRaw('otro.correo@example.test');

    expect($sentCount)->toBe(4);
});

it('bloquea el inicio de sesión después de tres intentos y mantiene accesible el formulario', function (): void {
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        $identifier = $attempt === 3 ? 'NO-EXISTE@EXAMPLE.TEST' : 'no-existe@example.test';
        $this->post(route('login.post'), ['login' => $identifier, 'password' => 'incorrecta'])
            ->assertRedirect();
    }

    $this->post(route('login.post'), ['login' => 'no-existe@example.test', 'password' => 'incorrecta'])
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertSee('Demasiados intentos de inicio de sesión')
        ->assertSee('Espera un minuto')
        ->assertSee('data-retry-after=', false);

    $this->get(route('login'))->assertOk();
    $this->post(route('login.post'), ['login' => 'otra-cuenta@example.test', 'password' => 'incorrecta'])
        ->assertRedirect();
});

it('limpia el contador de inicio de sesión después de autenticarse correctamente', function (): void {
    $user = User::factory()->create([
        'email' => 'limite-login@example.test',
        'institutional_id' => 'ALU-LOGIN-001',
        'password' => bcrypt('password-correcta'),
    ]);

    for ($attempt = 1; $attempt <= 2; $attempt++) {
        $this->post(route('login.post'), ['login' => $user->email, 'password' => 'incorrecta'])
            ->assertRedirect();
    }

    $this->post(route('login.post'), ['login' => $user->email, 'password' => 'password-correcta'])
        ->assertRedirect();

    auth()->logout();

    $this->post(route('login.post'), ['login' => $user->email, 'password' => 'incorrecta'])
        ->assertRedirect();
});

it('no revela si el identificador existe cuando las credenciales son incorrectas', function (): void {
    $user = User::factory()->create(['email' => 'cuenta-existente@example.test']);
    $message = 'Las credenciales proporcionadas no son válidas. Verifique sus datos o use la recuperación por token.';

    $this->from(route('login'))
        ->post(route('login.post'), ['login' => $user->email, 'password' => 'incorrecta'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', $message);

    $this->from(route('login'))
        ->post(route('login.post'), ['login' => 'cuenta-inexistente@example.test', 'password' => 'incorrecta'])
        ->assertRedirect(route('login'))
        ->assertSessionHas('error', $message);
});
