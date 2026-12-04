<?php

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Equipment;
use App\Models\Loan;
use App\Models\Sanction;
use App\Models\User;
use App\Notifications\LoanApprovalRequired;
use App\Notifications\SanctionRemoved;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function warningTestEquipment(string $code = 'WRN-001'): Equipment
{
    $category = Category::firstOrCreate(
        ['code' => 'WRN'],
        ['name' => 'Pruebas Advertencias']
    );

    return Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => $code,
        'serial_number' => 'SN-' . $code,
        'name' => 'Laptop de prueba',
        'brand' => 'Dell',
        'model' => 'Latitude',
        'status' => 'disponible',
        'functional_status' => 'funcional',
        'physical_condition' => 'bueno',
    ]);
}

it('allows sanctions only for students and teachers and filters staff from sanction controls', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, config('app.timezone')));

    $operator = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = User::factory()->create([
        'name' => 'Eligible student',
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ALUMNO,
    ]);
    $teacher = User::factory()->create([
        'name' => 'Eligible teacher',
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_DOCENTE,
    ]);

    $staffTargets = collect([
        User::ROLE_ADMIN,
        User::ROLE_SUPERVISOR,
        User::ROLE_ENCARGADO_PRESTAMOS,
        User::ROLE_ENCARGADO_ACTIVOS,
        User::ROLE_TECNICO,
    ])->map(fn (string $role): User => User::factory()->create([
        'name' => "Ineligible staff {$role}",
        'role' => $role,
        'user_type' => User::TYPE_ADMINISTRATIVO,
    ]));
    $staffWithAcademicType = User::factory()->create([
        'name' => 'Ineligible staff with teacher type',
        'role' => User::ROLE_TECNICO,
        'user_type' => User::TYPE_DOCENTE,
    ]);
    $administrativeUser = User::factory()->create([
        'name' => 'Ineligible administrative user',
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ADMINISTRATIVO,
    ]);

    $legacyStaffSanction = $staffTargets->first();
    $legacyStaffSanction->update(['status' => 'sancionado']);
    Sanction::create([
        'user_id' => $legacyStaffSanction->id,
        'applied_by_id' => $operator->id,
        'sanction_type' => Sanction::TYPE_WARNING,
        'reason' => 'Registro histórico de una cuenta interna',
        'start_date' => '2026-11-30',
        'status' => 'activa',
    ]);

    $this->actingAs($operator)
        ->get(route('sanctions.index'))
        ->assertOk()
        ->assertSee('Eligible student')
        ->assertSee('Eligible teacher')
        ->assertDontSee('Ineligible staff')
        ->assertDontSee('Ineligible administrative user');

    $targets = $staffTargets
        ->push($staffWithAcademicType, $administrativeUser);

    foreach ($targets as $target) {
        $sanctionCount = $target->sanctions()->count();
        $this->actingAs($operator)
            ->post(route('sanctions.store'), [
                'user_id' => $target->id,
                'sanction_type' => Sanction::TYPE_WARNING,
                'reason' => 'Intento de sanción a personal interno',
                'start_date' => '2026-11-30',
            ])
            ->assertSessionHasErrors('user_id');

        expect($target->sanctions()->count())->toBe($sanctionCount);
    }

    $this->actingAs($operator)
        ->postJson(route('sanctions.store'), [
            'user_id' => $staffTargets->first()->id,
            'sanction_type' => Sanction::TYPE_WARNING,
            'reason' => 'Intento por API a personal interno',
            'start_date' => '2026-11-30',
        ])
        ->assertUnprocessable()
        ->assertJsonPath('errors.user_id.0', 'Solo los alumnos y docentes pueden recibir sanciones.');

    foreach ([$student, $teacher] as $eligibleUser) {
        $this->actingAs($operator)
            ->post(route('sanctions.store'), [
                'user_id' => $eligibleUser->id,
                'sanction_type' => Sanction::TYPE_WARNING,
                'reason' => 'Sanción válida de prueba',
                'start_date' => '2026-11-30',
            ])
            ->assertRedirect(route('sanctions.index'));

        expect($eligibleUser->sanctions()->exists())->toBeTrue();
    }

    Carbon::setTestNow();
});

it('acumula advertencias de 1/4 a 3/4 sin bloquear y bloquea automáticamente al llegar a 4/4', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, config('app.timezone')));

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);
    $equipment = warningTestEquipment('WRN-100');

    // Advertencias 1, 2 y 3: no bloquean la cuenta
    foreach (range(1, 3) as $step) {
        $this->actingAs($admin)->post(route('sanctions.store'), [
            'user_id' => $student->id,
            'sanction_type' => Sanction::TYPE_WARNING,
            'reason' => "Retraso menor #{$step}",
            'start_date' => '2026-11-30',
        ])->assertRedirect(route('sanctions.index'));

        $student->refresh();

        expect($student->status)->toBe('activo')
            ->and($student->activeWarningsCount())->toBe($step)
            ->and($student->canBorrow())->toBeTrue();

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee("{$step}/4 advertencias");

        $this->actingAs($admin)
            ->get(route('sanctions.index'))
            ->assertOk()
            ->assertSee("{$step}/4 advertencias");

        $this->actingAs($student)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee("Llevas {$step} de 4 advertencias")
            ->assertSee("Retraso menor #{$step}")
            ->assertSee('Habilitado para préstamos');
    }

    // Con 3/4 advertencias aún puede solicitar un préstamo
    $this->actingAs($student)->post(route('public.catalog.request'), [
        'equipment_id' => $equipment->id,
        'purpose' => 'Práctica permitida con 3 advertencias',
        'location_of_use' => 'Aula 101',
        'expected_return_date' => '2026-12-01T10:00',
    ])->assertRedirect(route('public.catalog'));

    // Advertencia 4/4: bloquea automáticamente
    $this->actingAs($admin)->post(route('sanctions.store'), [
        'user_id' => $student->id,
        'sanction_type' => Sanction::TYPE_WARNING,
        'reason' => 'Cuarta falta consecutiva',
        'start_date' => '2026-11-30',
    ])->assertRedirect(route('sanctions.index'));

    $student->refresh();

    expect($student->status)->toBe('sancionado')
        ->and($student->activeWarningsCount())->toBe(4)
        ->and($student->canBorrow())->toBeFalse();

    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('4/4 - Bloqueado');

    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Llevas 4 de 4 advertencias')
        ->assertSee('Cuarta falta consecutiva')
        ->assertSee('Préstamos bloqueados');

    // Intento de solicitud de préstamo bloqueado
    $this->actingAs($student)->post(route('public.catalog.request'), [
        'equipment_id' => $equipment->id,
        'purpose' => 'No debería poder solicitar',
        'location_of_use' => 'Aula 101',
        'expected_return_date' => '2026-12-01T11:00',
    ])->assertForbidden();

    Carbon::setTestNow();
});

it('permite al administrador y al supervisor desbloquear manualmente un usuario, reiniciar advertencias a 0/4 y conservar el historial', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, config('app.timezone')));

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $supervisor = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $loanManager = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);
    $equipment = warningTestEquipment('WRN-200');

    // Acumular 4 advertencias hasta bloqueo automático
    foreach (range(1, 4) as $step) {
        $this->actingAs($admin)->post(route('sanctions.store'), [
            'user_id' => $student->id,
            'sanction_type' => Sanction::TYPE_WARNING,
            'reason' => "Advertencia historial #{$step}",
            'start_date' => '2026-11-30',
        ]);
    }

    expect($student->fresh()->status)->toBe('sancionado')
        ->and($student->fresh()->activeWarningsCount())->toBe(4);

    // El encargado de préstamos NO puede desbloquear la cuenta (403)
    $this->actingAs($loanManager)
        ->post(route('sanctions.unlock-user', $student))
        ->assertForbidden();

    // El supervisor SÍ puede desbloquear la cuenta manualmente
    $this->actingAs($supervisor)
        ->post(route('sanctions.unlock-user', $student), [
            'resolution_notes' => 'Situación regularizada en coordinación académica.',
        ])
        ->assertRedirect();

    $student->refresh();

    expect($student->status)->toBe('activo')
        ->and($student->activeWarningsCount())->toBe(0)
        ->and($student->canBorrow())->toBeTrue()
        ->and($student->sanctions()->count())->toBe(4)
        ->and($student->sanctions()->where('status', 'cumplida')->count())->toBe(4);

    // Vuelve a operar normalmente y puede solicitar préstamo
    $this->actingAs($student)->post(route('public.catalog.request'), [
        'equipment_id' => $equipment->id,
        'purpose' => 'Préstamo tras desbloqueo',
        'location_of_use' => 'Lab 2',
        'expected_return_date' => '2026-12-01T12:00',
    ])->assertRedirect(route('public.catalog'));

    Carbon::setTestNow();
});

it('permite aplicar bloqueo directo por falta grave y desbloquearlo manualmente solo por admin o supervisor', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, config('app.timezone')));

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $loanManager = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    $this->actingAs($admin)->post(route('sanctions.store'), [
        'user_id' => $student->id,
        'sanction_type' => Sanction::TYPE_DIRECT_BLOCK,
        'reason' => 'Extravió equipo institucional sin reporte',
        'start_date' => '2026-11-30',
    ])->assertRedirect(route('sanctions.index'));

    $directBlock = $student->sanctions()->latest('id')->first();
    $student->refresh();

    expect($student->status)->toBe('sancionado')
        ->and($student->hasDirectBlock())->toBeTrue()
        ->and($student->activeWarningsCount())->toBe(0)
        ->and($student->canBorrow())->toBeFalse();

    // Encargado de préstamos NO puede quitar falta grave ni desbloquear
    $this->actingAs($loanManager)
        ->post(route('sanctions.resolve', $directBlock), [
            'status' => 'cancelada',
            'resolution_notes' => 'Intento sin permiso',
        ])
        ->assertForbidden();

    $this->actingAs($loanManager)
        ->post(route('sanctions.unlock-user', $student))
        ->assertForbidden();

    // Administrador desbloquea correctamente
    $this->actingAs($admin)
        ->post(route('sanctions.unlock-user', $student))
        ->assertRedirect();

    $student->refresh();

    expect($student->status)->toBe('activo')
        ->and($student->hasDirectBlock())->toBeFalse()
        ->and($student->canBorrow())->toBeTrue()
        ->and($student->sanctions()->count())->toBe(1);

    Carbon::setTestNow();
});

it('permite al encargado de préstamos aplicar sanciones y quitar advertencias no bloqueantes, pero le impide desbloquear cuentas o quitar faltas graves', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, config('app.timezone')));

    $loanManager = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    // Ve el enlace a Sanciones en su módulo de préstamos y accede a /sanciones sin 403
    $this->actingAs($loanManager)
        ->get(route('loans.index'))
        ->assertOk()
        ->assertSee(route('sanctions.index'));

    $this->actingAs($loanManager)
        ->get(route('sanctions.index'))
        ->assertOk()
        ->assertSee('Control de Advertencias, Sanciones y Bloqueos')
        ->assertDontSee('id="modalUnlockUser"', false);

    // Aplica 2 advertencias y quita 1 advertencia individual (cuenta NO bloqueada) -> permitido
    foreach (range(1, 2) as $step) {
        $this->actingAs($loanManager)->post(route('sanctions.store'), [
            'user_id' => $student->id,
            'sanction_type' => Sanction::TYPE_WARNING,
            'reason' => "Advertencia menor #{$step}",
            'start_date' => '2026-11-30',
        ])->assertRedirect(route('sanctions.index'));
    }

    $firstWarning = $student->sanctions()->where('status', 'activa')->first();

    $this->actingAs($loanManager)->post(route('sanctions.resolve', $firstWarning), [
        'status' => 'cancelada',
        'resolution_notes' => 'Justificante presentado en ventanilla.',
    ])->assertRedirect(route('sanctions.index'));

    expect($student->fresh()->activeWarningsCount())->toBe(1)
        ->and($student->fresh()->status)->toBe('activo');

    // Completa hasta 4/4 advertencias para provocar bloqueo automático
    foreach (range(2, 4) as $step) {
        $this->actingAs($loanManager)->post(route('sanctions.store'), [
            'user_id' => $student->id,
            'sanction_type' => Sanction::TYPE_WARNING,
            'reason' => "Advertencia acumulación #{$step}",
            'start_date' => '2026-11-30',
        ])->assertRedirect(route('sanctions.index'));
    }

    expect($student->fresh()->status)->toBe('sancionado')
        ->and($student->fresh()->activeWarningsCount())->toBe(4);

    // Con la cuenta bloqueada (4/4), el encargado NO puede quitar una advertencia ni desbloquear la cuenta (403)
    $warningOnBlockedAccount = $student->sanctions()->where('status', 'activa')->latest('id')->first();

    $this->actingAs($loanManager)
        ->post(route('sanctions.resolve', $warningOnBlockedAccount), [
            'status' => 'cumplida',
            'resolution_notes' => 'No debería poder desbloquear quitando una advertencia',
        ])
        ->assertForbidden();

    $this->actingAs($loanManager)
        ->post(route('sanctions.unlock-user', $student))
        ->assertForbidden();

    expect($student->fresh()->status)->toBe('sancionado')
        ->and($student->fresh()->activeWarningsCount())->toBe(4);

    // En la vista no se muestran botones de desbloqueo al encargado de préstamos
    $this->actingAs($loanManager)
        ->get(route('sanctions.index'))
        ->assertOk()
        ->assertSee('Solo Admin / Supervisor')
        ->assertDontSee('Desbloquear (0/4)');

    Carbon::setTestNow();
});

it('marca las notificaciones como vistas automáticamente al abrirlas o descartarlas y oculta el badge visual', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 30, 10, 0, 0, config('app.timezone')));

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    // Generar una notificación de advertencia
    $this->actingAs($admin)->post(route('sanctions.store'), [
        'user_id' => $student->id,
        'sanction_type' => Sanction::TYPE_WARNING,
        'reason' => 'Notificación de advertencia de prueba',
        'start_date' => '2026-11-30',
    ])->assertRedirect(route('sanctions.index'));

    expect($student->unreadNotifications()->count())->toBe(1);

    // Antes de abrirla: aparece el badge indicador de no leída
    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="notifications-unread-badge"', false)
        ->assertSee('Notificación de advertencia de prueba');

    // Al abrir el panel de notificaciones, se marcan como vistas en el backend
    $this->actingAs($student)
        ->postJson(route('notifications.read-all'))
        ->assertOk()
        ->assertJson([
            'success' => true,
            'unread_count' => 0,
        ]);

    expect($student->fresh()->unreadNotifications()->count())->toBe(0);

    // Al recargar: el badge visual y la notificación ya desaparecieron
    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('id="notifications-unread-badge"', false)
        ->assertSee('Sin notificaciones pendientes.');

    // Sin embargo, la notificación quedó registrada permanentemente en su bitácora personal
    expect(ActivityLog::query()
        ->where('user_id', $student->id)
        ->where('event', 'notificacion.recibida')
        ->exists())->toBeTrue();

    $this->actingAs($student)
        ->get(route('portal.activity', ['tipo' => 'notificaciones']))
        ->assertOk()
        ->assertSee('Notificación recibida')
        ->assertSee('Notificación de advertencia de prueba');

    Carbon::setTestNow();
});

it('permite cerrar de forma persistente la alerta fija de préstamo no aceptado sin que reaparezca al recargar', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0, config('app.timezone')));

    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    $rejectedLoan = Loan::create([
        'folio' => 'PR-2026-DISMISS1',
        'user_id' => $student->id,
        'purpose' => 'Práctica de laboratorio',
        'expected_return_date' => now()->addDay(),
        'status' => 'rechazado',
        'rejection_reason' => 'Equipo en mantenimiento preventivo.',
    ]);

    // Antes de cerrar: la alerta fija aparece con su botón de cierre
    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('id="rejected-loans-alert"', false)
        ->assertSee('Tienes una solicitud de préstamo no aceptada');

    // Al cerrar la alerta, se guarda el estado persistente en BD
    $this->actingAs($student)
        ->postJson(route('alerts.rejected-loans.dismiss'), [
            'loan_ids' => [$rejectedLoan->id],
        ])
        ->assertOk()
        ->assertJson([
            'success' => true,
            'dismissed_count' => 1,
        ]);

    expect($rejectedLoan->fresh()->rejection_alert_dismissed_at)->not->toBeNull();

    // Al recargar el dashboard: la alerta fija ya no vuelve a aparecer
    $this->actingAs($student)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('id="rejected-loans-alert"', false)
        ->assertSee('PR-2026-DISMISS1');

    Carbon::setTestNow();
});

it('registra automáticamente las notificaciones recibidas en la bitácora personal de cualquier rol y envía notificación al retirar una amonestación', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0, config('app.timezone')));

    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $supervisor = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $loanManager = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $student = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    // 1. Notificación enviada a un Supervisor queda registrada en su propia bitácora
    $loan = Loan::create([
        'folio' => 'PR-2026-SUP01',
        'user_id' => $student->id,
        'purpose' => 'Evento masivo',
        'expected_return_date' => now()->addDay(),
        'status' => 'solicitado',
        'requires_supervisor_approval' => true,
    ]);
    $supervisor->notify(new LoanApprovalRequired($loan));

    expect(ActivityLog::query()
        ->where('user_id', $supervisor->id)
        ->where('event', 'notificacion.recibida')
        ->exists())->toBeTrue();

    $this->actingAs($supervisor)
        ->get(route('portal.activity', ['tipo' => 'notificaciones']))
        ->assertOk()
        ->assertSee('Un préstamo de más de 10 equipos requiere revisión y aprobación.');

    // 2. Retirar una advertencia individual envía notificación automática SanctionRemoved y la guarda en bitácora
    $this->actingAs($admin)->post(route('sanctions.store'), [
        'user_id' => $student->id,
        'sanction_type' => Sanction::TYPE_WARNING,
        'reason' => 'Retraso menor de entrega',
        'start_date' => '2026-12-03',
    ])->assertRedirect(route('sanctions.index'));

    $warning = $student->sanctions()->latest('id')->first();

    $this->actingAs($loanManager)->post(route('sanctions.resolve', $warning), [
        'status' => 'cancelada',
        'resolution_notes' => 'Retiro por justificante médico válido.',
    ])->assertRedirect(route('sanctions.index'));

    expect($student->notifications()->where('type', SanctionRemoved::class)->exists())->toBeTrue()
        ->and(ActivityLog::query()
            ->where('user_id', $student->id)
            ->where('event', 'notificacion.recibida')
            ->get()
            ->contains(fn (ActivityLog $log) => str_contains((string) ($log->metadata['message'] ?? ''), 'Se retiró una amonestación')))
        ->toBeTrue();

    $this->actingAs($student)
        ->get(route('portal.activity', ['tipo' => 'notificaciones']))
        ->assertOk()
        ->assertSee('Se retiró una amonestación')
        ->assertSee('Retiro por justificante médico válido.');

    Carbon::setTestNow();
});

it('impide que un administrador se bloquee, desactive o sancione a sí mismo, pero le permite gestionar a otros usuarios', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 3, 10, 0, 0, config('app.timezone')));

    $admin = User::factory()->create([
        'role' => User::ROLE_ADMIN,
        'status' => 'activo',
    ]);
    $otherUser = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    // 1. No puede desactivarse/bloquearse mediante toggle-status (web ni JSON)
    $this->actingAs($admin)
        ->post(route('users.toggle-status', $admin))
        ->assertRedirect()
        ->assertSessionHas('error', 'No puedes bloquear o desactivar tu propia cuenta.');

    $this->actingAs($admin)
        ->postJson(route('users.toggle-status', $admin))
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'No puedes bloquear o desactivar tu propia cuenta.',
        ]);

    expect($admin->fresh()->status)->toBe('activo');

    // 2. No puede cambiar su propio estatus a inactivo/sancionado mediante update
    $this->actingAs($admin)
        ->put(route('users.update', $admin), [
            'name' => $admin->name,
            'institutional_id' => $admin->institutional_id,
            'email' => $admin->email,
            'role' => $admin->role,
            'user_type' => $admin->user_type,
            'status' => 'sancionado',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'No puedes bloquear, sancionar o desactivar tu propia cuenta.');

    expect($admin->fresh()->status)->toBe('activo');

    // 3. No puede imponerse advertencias ni bloqueo directo mediante sanctions.store (web ni JSON)
    $this->actingAs($admin)
        ->post(route('sanctions.store'), [
            'user_id' => $admin->id,
            'sanction_type' => Sanction::TYPE_DIRECT_BLOCK,
            'reason' => 'Intento de auto-bloqueo',
            'start_date' => '2026-12-03',
        ])
        ->assertRedirect()
        ->assertSessionHas('error', 'No puedes bloquear o sancionar tu propia cuenta.');

    $this->actingAs($admin)
        ->postJson(route('sanctions.store'), [
            'user_id' => $admin->id,
            'sanction_type' => Sanction::TYPE_WARNING,
            'reason' => 'Intento de auto-advertencia',
            'start_date' => '2026-12-03',
        ])
        ->assertStatus(422)
        ->assertJson([
            'success' => false,
            'message' => 'No puedes bloquear o sancionar tu propia cuenta.',
        ]);

    expect($admin->fresh()->status)->toBe('activo')
        ->and($admin->sanctions()->count())->toBe(0);

    // 4. En las vistas Blade, aparece "Tu cuenta" y no se muestran botones para desactivarse ni su opción en el selector de sanciones
    $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->assertSee('Tu cuenta')
        ->assertDontSee(route('users.toggle-status', $admin))
        ->assertSee(route('users.toggle-status', $otherUser));

    $this->actingAs($admin)
        ->get(route('sanctions.index'))
        ->assertOk()
        ->assertDontSee('<option value="' . $admin->id . '">', false)
        ->assertSee('<option value="' . $otherUser->id . '">', false);

    // 5. Sigue pudiendo sancionar, bloquear y desbloquear a otros usuarios normalmente
    $this->actingAs($admin)
        ->post(route('sanctions.store'), [
            'user_id' => $otherUser->id,
            'sanction_type' => Sanction::TYPE_DIRECT_BLOCK,
            'reason' => 'Bloqueo válido a otro usuario',
            'start_date' => '2026-12-03',
        ])
        ->assertRedirect(route('sanctions.index'));

    expect($otherUser->fresh()->status)->toBe('sancionado');

    $this->actingAs($admin)
        ->post(route('sanctions.unlock-user', $otherUser))
        ->assertRedirect();

    expect($otherUser->fresh()->status)->toBe('activo');

    Carbon::setTestNow();
});
