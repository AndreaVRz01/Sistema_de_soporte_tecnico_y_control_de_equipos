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
        ->assertSee('Límite de notificaciones alcanzado');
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
