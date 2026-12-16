<?php

use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function prepareDamageReportReturn(): array
{
    $borrower = User::factory()->create(['role' => User::ROLE_USUARIO]);
    $receiver = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $category = Category::create(['name' => 'Computo', 'code' => 'DAMAGE']);
    $equipment = Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'DAMAGE-001',
        'serial_number' => 'DAMAGE-SN-001',
        'name' => 'Laptop de prueba',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'status' => 'prestado',
        'physical_condition' => 'bueno',
        'location' => 'Almacén',
    ]);
    $loan = Loan::create([
        'folio' => 'PR-DAMAGE-001',
        'user_id' => $borrower->id,
        'purpose' => 'Prueba de devolución',
        'request_date' => now()->subDays(2),
        'loan_date' => now()->subDay(),
        'expected_return_date' => now()->addDay(),
        'status' => 'entregado',
    ]);
    $loanItem = LoanItem::create([
        'loan_id' => $loan->id,
        'equipment_id' => $equipment->id,
        'condition_on_loan' => 'bueno',
        'quantity' => 1,
    ]);

    return compact('borrower', 'receiver', 'equipment', 'loan', 'loanItem');
}

function submitDamageReportReturn(array $context): void
{
    test()->actingAs($context['receiver'])
        ->post(route('loans.return', $context['loan']), [
            'items' => [[
                'loan_item_id' => $context['loanItem']->id,
                'condition_on_return' => 'dañado',
                'damage_description' => 'La pantalla presenta una fractura visible.',
                'notes_on_return' => 'Se recibió con el cargador.',
            ]],
        ])
        ->assertRedirect(route('loans.index'));
}

it('registra una devolución dañada como reporte pendiente sin emitir ticket', function (): void {
    $context = prepareDamageReportReturn();
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO]);

    $this->actingAs($context['receiver'])
        ->post(route('loans.return', $context['loan']), [
            'assigned_technician_id' => $technician->id,
            'items' => [[
                'loan_item_id' => $context['loanItem']->id,
                'condition_on_return' => 'dañado',
                'damage_description' => 'Daño reportado.',
            ]],
        ])
        ->assertForbidden();
    expect(DamageReport::count())->toBe(0);

    submitDamageReportReturn($context);

    $report = DamageReport::sole();
    expect($report->status)->toBe(DamageReport::STATUS_PENDING)
        ->and($report->reported_by_id)->toBe($context['receiver']->id)
        ->and($report->description)->toBe('La pantalla presenta una fractura visible.')
        ->and($report->notes)->toBe('Se recibió con el cargador.')
        ->and($report->created_at)->not->toBeNull()
        ->and(Incident::count())->toBe(0);
});

it('permite a supervisor y administrador asignar reportes y genera un ticket enlazado', function (string $role): void {
    $context = prepareDamageReportReturn();
    submitDamageReportReturn($context);
    $report = DamageReport::sole();
    $reviewer = User::factory()->create(['role' => $role]);
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO, 'status' => 'activo']);

    $this->actingAs($reviewer)
        ->get(route('damage-reports.index'))
        ->assertOk()
        ->assertSee($report->description);

    $this->actingAs($reviewer)
        ->post(route('damage-reports.assign', $report), [
            'assigned_technician_id' => $technician->id,
        ])
        ->assertRedirect();

    $incident = Incident::sole();
    expect($report->fresh()->status)->toBe(DamageReport::STATUS_TICKET_GENERATED)
        ->and($report->fresh()->incident_id)->toBe($incident->id)
        ->and($report->fresh()->reviewed_by_id)->toBe($reviewer->id)
        ->and($report->fresh()->assigned_by_id)->toBe($reviewer->id)
        ->and($report->fresh()->assigned_at)->not->toBeNull()
        ->and($incident->assigned_technician_id)->toBe($technician->id)
        ->and($incident->loan_item_id)->toBe($context['loanItem']->id)
        ->and($incident->status)->toBe('asignado');

    $this->actingAs($reviewer)
        ->post(route('damage-reports.assign', $report), [
            'assigned_technician_id' => $technician->id,
        ])
        ->assertSessionHasErrors('damage_report');
    expect(Incident::count())->toBe(1);
})->with([
    'supervisor' => [User::ROLE_SUPERVISOR],
    'administrador' => [User::ROLE_ADMIN],
]);

it('deniega a otros roles revisar o asignar reportes y modificar su asignación técnica', function (): void {
    $context = prepareDamageReportReturn();
    submitDamageReportReturn($context);
    $report = DamageReport::sole();
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO]);

    foreach ([User::ROLE_ENCARGADO_PRESTAMOS, User::ROLE_ENCARGADO_ACTIVOS, User::ROLE_TECNICO] as $role) {
        $user = User::factory()->create(['role' => $role]);
        $this->actingAs($user)
            ->get(route('damage-reports.index'))
            ->assertForbidden();
        $this->actingAs($user)
            ->post(route('damage-reports.assign', $report), [
                'assigned_technician_id' => $technician->id,
            ])
            ->assertForbidden();
    }

    $this->actingAs($context['receiver'])
        ->post(route('incidents.store'), [
            'equipment_id' => $context['equipment']->id,
            'title' => 'Ticket directo',
            'description' => 'Intento de asignación técnica desde la recepción.',
            'type' => 'daño_fisico',
            'priority' => 'alta',
            'assigned_technician_id' => $technician->id,
        ])
        ->assertForbidden();

    $this->actingAs(User::factory()->create(['role' => User::ROLE_ENCARGADO_ACTIVOS]))
        ->post(route('incidents.store'), [
            'equipment_id' => $context['equipment']->id,
            'title' => 'Ticket independiente',
            'description' => 'Intento de evitar la revisión del reporte.',
            'type' => 'daño_fisico',
            'priority' => 'alta',
        ])
        ->assertForbidden();

    expect(DamageReport::sole()->status)->toBe(DamageReport::STATUS_PENDING)
        ->and(Incident::count())->toBe(0);
});

it('bloquea a encargados de activos la reasignación desde el ticket y conserva el ciclo de estado', function (): void {
    $context = prepareDamageReportReturn();
    submitDamageReportReturn($context);
    $report = DamageReport::sole();
    $reviewer = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO, 'status' => 'activo']);
    $otherTechnician = User::factory()->create(['role' => User::ROLE_TECNICO, 'status' => 'activo']);

    $this->actingAs($reviewer)
        ->post(route('damage-reports.assign', $report), [
            'assigned_technician_id' => $technician->id,
        ])
        ->assertRedirect();
    $incident = Incident::sole();

    $this->actingAs(User::factory()->create(['role' => User::ROLE_ENCARGADO_ACTIVOS]))
        ->post(route('incidents.assign', $incident), [
            'assigned_technician_id' => $otherTechnician->id,
        ])
        ->assertForbidden();

    $this->actingAs($technician)
        ->post(route('incidents.log', $incident), [
            'activity' => 'Inicio de diagnóstico',
            'notes' => 'Se revisan pantalla y conexiones.',
            'status_after' => 'en_diagnostico',
        ])
        ->assertRedirect();
    expect($report->fresh()->status)->toBe(DamageReport::STATUS_IN_PROGRESS);

    $this->actingAs($technician)
        ->post(route('incidents.resolve', $incident), [
            'diagnostic' => 'Panel dañado.',
            'solution_applied' => 'Se reemplazó el panel.',
            'equipment_status' => 'disponible',
            'physical_condition' => 'bueno',
        ])
        ->assertRedirect(route('incidents.index'));

    expect($report->fresh()->status)->toBe(DamageReport::STATUS_RESOLVED);
});

it('exige descripción de daño y rechaza activos de otro préstamo al registrar la devolución', function (): void {
    $context = prepareDamageReportReturn();

    $this->actingAs($context['receiver'])
        ->post(route('loans.return', $context['loan']), [
            'items' => [[
                'loan_item_id' => $context['loanItem']->id,
                'condition_on_return' => 'dañado',
            ]],
        ])
        ->assertSessionHasErrors('items.0.damage_description');

    $otherLoan = Loan::create([
        'folio' => 'PR-DAMAGE-OTHER',
        'user_id' => $context['borrower']->id,
        'purpose' => 'Otro préstamo',
        'request_date' => now(),
        'expected_return_date' => now()->addDay(),
        'status' => 'entregado',
    ]);
    $otherItem = LoanItem::create([
        'loan_id' => $otherLoan->id,
        'equipment_id' => Equipment::create([
            'category_id' => $context['equipment']->category_id,
            'inventory_code' => 'DAMAGE-002',
            'serial_number' => 'DAMAGE-SN-002',
            'name' => 'Equipo externo',
            'brand' => 'Marca',
            'model' => 'Modelo',
        ])->id,
        'condition_on_loan' => 'bueno',
    ]);

    $this->actingAs($context['receiver'])
        ->post(route('loans.return', $context['loan']), [
            'items' => [[
                'loan_item_id' => $otherItem->id,
                'condition_on_return' => 'bueno',
            ]],
        ])
        ->assertSessionHasErrors('items.0.loan_item_id');
});
