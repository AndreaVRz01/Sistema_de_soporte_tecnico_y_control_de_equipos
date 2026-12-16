<?php

use App\Models\ActivityLog;
use App\Models\User;
use App\Notifications\RegistrationStatusNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

function registrationPayload(array $overrides = []): array
{
    return array_merge([
        'name' => 'Persona de prueba',
        'email' => 'persona@example.test',
        'user_type' => User::TYPE_ALUMNO,
        'institutional_id' => 'ALU-TEST-100',
        'password' => 'ClaveSegura123!',
        'password_confirmation' => 'ClaveSegura123!',
    ], $overrides);
}

function pendingRegistration(array $overrides = []): User
{
    return User::factory()->create(array_merge([
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ALUMNO,
        'status' => 'inactivo',
        'registration_status' => User::REGISTRATION_PENDING,
    ], $overrides));
}

it('requires a student enrollment number and stores public registrations as pending', function (): void {
    $this->get(route('register'))
        ->assertOk()
        ->assertSee('Crea tu cuenta SIGA')
        ->assertSee('name="institutional_id"', false);

    $this->post(route('register.store'), registrationPayload(['institutional_id' => '']))
        ->assertSessionHasErrors('institutional_id');

    $this->post(route('register.store'), registrationPayload())
        ->assertRedirect(route('login'))
        ->assertSessionHas('success');

    $user = User::where('email', 'persona@example.test')->firstOrFail();

    expect($user->role)->toBe(User::ROLE_USUARIO)
        ->and($user->status)->toBe('inactivo')
        ->and($user->registration_status)->toBe(User::REGISTRATION_PENDING)
        ->and($user->registration_reviewed_by_id)->toBeNull();

    $this->post(route('login.post'), [
        'login' => $user->email,
        'password' => 'ClaveSegura123!',
    ])->assertSessionHas('error', 'Tu solicitud de registro aún está pendiente de aprobación.');

    $this->assertGuest();
});

it('allows professors to register without an institutional id', function (): void {
    $this->post(route('register.store'), registrationPayload([
        'email' => 'profesor@example.test',
        'user_type' => User::TYPE_DOCENTE,
        'institutional_id' => '',
    ]))->assertRedirect(route('login'));

    $professor = User::where('email', 'profesor@example.test')->firstOrFail();

    expect($professor->user_type)->toBe(User::TYPE_DOCENTE)
        ->and($professor->institutional_id)->toBeNull()
        ->and($professor->registration_status)->toBe(User::REGISTRATION_PENDING);
});

it('allows only administrators supervisors and loan managers to review registrations', function (string $role): void {
    $actor = User::factory()->create(['role' => $role]);

    $this->actingAs($actor)
        ->get(route('users.registrations.index'))
        ->assertOk();
})->with([
    'administrator' => User::ROLE_ADMIN,
    'supervisor' => User::ROLE_SUPERVISOR,
    'loan manager' => User::ROLE_ENCARGADO_PRESTAMOS,
]);

it('denies other roles access to registration approvals', function (string $role): void {
    $actor = User::factory()->create(['role' => $role]);

    $this->actingAs($actor)
        ->get(route('users.registrations.index'))
        ->assertForbidden();
})->with([
    'asset manager' => User::ROLE_ENCARGADO_ACTIVOS,
    'technician' => User::ROLE_TECNICO,
    'requester' => User::ROLE_USUARIO,
]);

it('activates approved accounts and blocks rejected accounts from login', function (): void {
    $supervisor = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $loanManager = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);

    $this->post(route('register.store'), registrationPayload([
        'email' => 'approved@example.test',
    ]))->assertRedirect(route('login'));
    $approved = User::where('email', 'approved@example.test')->firstOrFail();

    $this->actingAs($supervisor)
        ->post(route('users.registrations.approve', $approved))
        ->assertRedirect()
        ->assertSessionHas('success');

    $approved->refresh();
    expect($approved->registration_status)->toBe(User::REGISTRATION_APPROVED)
        ->and($approved->status)->toBe('activo')
        ->and($approved->registration_reviewed_by_id)->toBe($supervisor->id)
        ->and($approved->registration_reviewed_at)->not->toBeNull();

    $this->post(route('login.post'), [
        'login' => $approved->email,
        'password' => 'ClaveSegura123!',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($approved);

    auth()->logout();
    $this->post(route('register.store'), registrationPayload([
        'email' => 'rejected@example.test',
        'institutional_id' => 'ALU-TEST-101',
    ]))->assertRedirect(route('login'));
    $rejected = User::where('email', 'rejected@example.test')->firstOrFail();

    $this->actingAs($loanManager)
        ->post(route('users.registrations.reject', $rejected), [
            'rejection_reason' => 'No fue posible validar los datos registrados.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($rejected->fresh()->registration_status)->toBe(User::REGISTRATION_REJECTED);

    auth()->logout();
    $this->post(route('login.post'), [
        'login' => $rejected->email,
        'password' => 'ClaveSegura123!',
    ])->assertSessionHas('error', 'Tu solicitud de registro no fue aprobada. Contacta al área de préstamos para más información.');

    $this->assertGuest();
});

it('filters registration requests and explains the scope of bulk actions', function (): void {
    $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
    pendingRegistration(['name' => 'Ana Alumna']);
    pendingRegistration(['name' => 'Bruno Docente', 'user_type' => User::TYPE_DOCENTE]);

    $this->actingAs($reviewer)
        ->get(route('users.registrations.index', ['user_type' => User::TYPE_ALUMNO, 'search' => 'Ana']))
        ->assertOk()
        ->assertSee('Ana Alumna')
        ->assertDontSee('Bruno Docente')
        ->assertSee('Aprobar todas (1)')
        ->assertSee('que coincidan con los filtros');
});

it('approves every pending registration matching the active filters and notifies the applicants', function (): void {
    Notification::fake();
    $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $search = 'Aprobacion-' . Str::uuid()->toString();
    $matchingStudent = pendingRegistration(['name' => "{$search} Alumna"]);
    $otherStudent = pendingRegistration(['name' => 'Beatriz Alumna']);
    $teacher = pendingRegistration([
        'name' => "{$search} Docente",
        'user_type' => User::TYPE_DOCENTE,
    ]);

    $this->actingAs($reviewer)
        ->post(route('users.registrations.approve-all'), [
            'user_type' => User::TYPE_ALUMNO,
            'search' => $search,
            'expected_count' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', '1 solicitud aprobada. Se envió la notificación por correo.');

    expect($matchingStudent->fresh()->registration_status)->toBe(User::REGISTRATION_APPROVED)
        ->and($matchingStudent->fresh()->status)->toBe('activo')
        ->and($matchingStudent->fresh()->registration_reviewed_by_id)->toBe($reviewer->id)
        ->and($otherStudent->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING)
        ->and($teacher->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING);

    expect(ActivityLog::query()
        ->where('user_id', $reviewer->id)
        ->where('event', 'usuario.registro_aprobado')
        ->where('subject_id', $matchingStudent->id)
        ->exists())->toBeTrue();
    Notification::assertSentTo($matchingStudent, RegistrationStatusNotification::class);
    Notification::assertNotSentTo($otherStudent, RegistrationStatusNotification::class);
});

it('does not execute a bulk approval when the pending count changed after the list loaded', function (): void {
    Notification::fake();
    $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = pendingRegistration();

    $this->actingAs($reviewer)
        ->post(route('users.registrations.approve-all'), ['expected_count' => 0])
        ->assertRedirect()
        ->assertSessionHas('error', 'La cantidad de solicitudes cambió. Actualiza la lista y confirma nuevamente.');

    expect($student->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING);
    Notification::assertNothingSent();
});

it('rejects selected requests with a stored reason and leaves unselected requests pending', function (): void {
    Notification::fake();
    $reviewer = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $selected = pendingRegistration(['name' => 'Solicitante seleccionado']);
    $unselected = pendingRegistration(['name' => 'Solicitante no seleccionado']);

    $this->actingAs($reviewer)
        ->post(route('users.registrations.reject-selected'), [
            'registration_ids' => [$selected->id],
            'rejection_reason' => 'La matrícula no coincide con el registro institucional.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', '1 solicitud rechazada. Se envió la notificación por correo.');

    expect($selected->fresh()->registration_status)->toBe(User::REGISTRATION_REJECTED)
        ->and($selected->fresh()->registration_rejection_reason)->toBe('La matrícula no coincide con el registro institucional.')
        ->and($selected->fresh()->status)->toBe('inactivo')
        ->and($unselected->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING);

    Notification::assertSentTo($selected, RegistrationStatusNotification::class);
});

it('rejects a selected batch atomically when an id falls outside the active filters', function (): void {
    Notification::fake();
    $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = pendingRegistration(['user_type' => User::TYPE_ALUMNO]);
    $teacher = pendingRegistration(['user_type' => User::TYPE_DOCENTE]);

    $this->actingAs($reviewer)
        ->post(route('users.registrations.reject-selected'), [
            'registration_ids' => [$student->id, $teacher->id],
            'user_type' => User::TYPE_ALUMNO,
            'rejection_reason' => 'No se pudieron validar los datos.',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    expect($student->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING)
        ->and($teacher->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING);
    Notification::assertNothingSent();
});

it('rejects all matching requests with a reason and notifies the applicants', function (): void {
    Notification::fake();
    $reviewer = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $student = pendingRegistration(['name' => 'Carlos Alumno']);
    $teacher = pendingRegistration([
        'name' => 'Diana Docente',
        'user_type' => User::TYPE_DOCENTE,
    ]);

    $this->actingAs($reviewer)
        ->post(route('users.registrations.reject-all'), [
            'user_type' => User::TYPE_DOCENTE,
            'rejection_reason' => 'Falta la información de la facultad.',
            'expected_count' => 1,
        ])
        ->assertRedirect()
        ->assertSessionHas('success', '1 solicitud rechazada. Se envió la notificación por correo.');

    expect($teacher->fresh()->registration_status)->toBe(User::REGISTRATION_REJECTED)
        ->and($teacher->fresh()->registration_rejection_reason)->toBe('Falta la información de la facultad.')
        ->and($student->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING);

    Notification::assertSentTo($teacher, RegistrationStatusNotification::class);
    Notification::assertNotSentTo($student, RegistrationStatusNotification::class);
});

it('requires a rejection reason and prevents unauthorized bulk review', function (): void {
    $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = pendingRegistration();

    $this->actingAs($reviewer)
        ->post(route('users.registrations.reject', $student))
        ->assertSessionHasErrors('rejection_reason');

    $requester = User::factory()->create(['role' => User::ROLE_USUARIO]);
    $this->actingAs($requester)
        ->post(route('users.registrations.approve-all'))
        ->assertForbidden();

    expect($student->fresh()->registration_status)->toBe(User::REGISTRATION_PENDING);
});

it('resends registration instructions to eligible pending users only', function (): void {
    Notification::fake();
    $reviewer = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = pendingRegistration();
    $staff = pendingRegistration([
        'role' => User::ROLE_ADMIN,
        'user_type' => User::TYPE_ADMINISTRATIVO,
    ]);

    $this->actingAs($reviewer)
        ->post(route('users.registrations.resend-link', $student))
        ->assertRedirect()
        ->assertSessionHas('success');

    $this->post(route('users.registrations.resend-link', $staff))
        ->assertRedirect()
        ->assertSessionHas('error');

    Notification::assertSentTo($student, RegistrationStatusNotification::class);
    Notification::assertNotSentTo($staff, RegistrationStatusNotification::class);
});

it('requires an approved requester account to place a public loan request', function (): void {
    $this->post(route('public.catalog.request'), [])
        ->assertRedirect(route('login'));

    $pendingUser = User::factory()->create([
        'status' => 'inactivo',
        'registration_status' => User::REGISTRATION_PENDING,
    ]);

    $this->actingAs($pendingUser)
        ->post(route('public.catalog.request'), [])
        ->assertForbidden();
});
