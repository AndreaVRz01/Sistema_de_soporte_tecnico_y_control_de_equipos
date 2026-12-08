<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Incident;
use App\Models\MovimientoRefaccion;
use App\Models\Refaccion;
use App\Models\SolicitudRefaccion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeIncidentForSparePartsFlow(User $technician): Incident
{
    $category = Category::create(['name' => 'Computo', 'code' => 'COMP']);
    $equipment = Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'COMP-001',
        'serial_number' => 'COMP-SN-001',
        'name' => 'Equipo de prueba',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'status' => 'en_mantenimiento',
        'physical_condition' => 'bueno',
        'location' => 'Laboratorio',
    ]);

    return Incident::create([
        'ticket_code' => 'TK-2026-9001',
        'equipment_id' => $equipment->id,
        'reported_by_id' => $technician->id,
        'assigned_technician_id' => $technician->id,
        'title' => 'Falla de prueba',
        'description' => 'Descripción de prueba',
        'type' => 'hardware',
        'priority' => 'media',
        'status' => 'en_reparacion',
        'reported_at' => now(),
    ]);
}

it('restricts refacciones inventory to the asset team and excludes loan staff and users', function (): void {
    foreach ([User::ROLE_ADMIN, User::ROLE_SUPERVISOR, User::ROLE_ENCARGADO_ACTIVOS] as $role) {
        $this->actingAs(User::factory()->create(['role' => $role]))
            ->get(route('refacciones.index'))
            ->assertOk();
    }

    foreach ([
        User::ROLE_ENCARGADO_PRESTAMOS,
        User::ROLE_TECNICO,
        User::ROLE_USUARIO,
    ] as $role) {
        $userType = $role === User::ROLE_USUARIO ? User::TYPE_DOCENTE : null;
        $user = User::factory()->create(array_filter([
            'role' => $role,
            'user_type' => $userType,
        ], fn ($value) => $value !== null));

        $this->actingAs($user)
            ->get(route('refacciones.index'))
            ->assertForbidden();
    }
});

it('lets an assigned technician request available parts and only deducts stock when the request is supplied', function (): void {
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO]);
    $incident = makeIncidentForSparePartsFlow($technician);
    $refaccion = Refaccion::create([
        'nombre' => 'Unidad de memoria',
        'codigo' => 'RAM-001',
        'compatibilidad' => 'Modelo de prueba',
        'stock' => 5,
        'estado' => 'activa',
    ]);

    $this->actingAs($technician)
        ->get(route('incidents.show', $incident))
        ->assertOk()
        ->assertSee('Solicitar refacciones')
        ->assertSee('Stock 5');

    $this->actingAs($technician)
        ->post(route('incidents.refacciones.store', $incident), [
            'items' => [
                ['refaccion_id' => $refaccion->id, 'cantidad' => 2],
            ],
            'justificacion' => 'La memoria actual presenta fallas intermitentes.',
        ])
        ->assertRedirect();

    $solicitud = SolicitudRefaccion::sole();
    expect($solicitud->estado)->toBe('pendiente')
        ->and($refaccion->fresh()->stock)->toBe(5)
        ->and(MovimientoRefaccion::count())->toBe(0);

    $supervisor = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $this->actingAs($supervisor)
        ->post(route('incidents.refacciones.review', [$incident, $solicitud]), [
            'decision' => 'surtir',
            'nota_revision' => 'Entrega autorizada.',
        ])
        ->assertRedirect();

    expect($solicitud->fresh()->estado)->toBe('surtida')
        ->and($refaccion->fresh()->stock)->toBe(3)
        ->and(MovimientoRefaccion::sole()->only(['tipo', 'cantidad', 'incident_id']))->toMatchArray([
            'tipo' => 'salida',
            'cantidad' => 2,
            'incident_id' => $incident->id,
        ]);
});

it('prevents technicians from requesting parts for another technician ticket and rejects oversubscription', function (): void {
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO]);
    $otherTechnician = User::factory()->create(['role' => User::ROLE_TECNICO]);
    $incident = makeIncidentForSparePartsFlow($otherTechnician);
    $refaccion = Refaccion::create([
        'nombre' => 'Ventilador',
        'codigo' => 'FAN-001',
        'stock' => 1,
        'estado' => 'activa',
    ]);

    $this->actingAs($technician)
        ->post(route('incidents.refacciones.store', $incident), [
            'items' => [['refaccion_id' => $refaccion->id, 'cantidad' => 1]],
            'justificacion' => 'Cambio requerido para el ticket.',
        ])
        ->assertForbidden();

    $this->actingAs($otherTechnician)
        ->post(route('incidents.refacciones.store', $incident), [
            'items' => [['refaccion_id' => $refaccion->id, 'cantidad' => 2]],
            'justificacion' => 'Cambio requerido para el ticket.',
        ])
        ->assertSessionHasErrors('items');

    expect(SolicitudRefaccion::count())->toBe(0)
        ->and($refaccion->fresh()->stock)->toBe(1);

    $this->actingAs($otherTechnician)
        ->post(route('incidents.refacciones.store', $incident), [
            'items' => [['refaccion_id' => $refaccion->id, 'cantidad' => 1]],
            'justificacion' => 'Cambio requerido para el ticket.',
        ])
        ->assertRedirect();

    $pendingRequest = SolicitudRefaccion::sole();
    $refaccion->update(['stock' => 0]);
    $assetManager = User::factory()->create(['role' => User::ROLE_ENCARGADO_ACTIVOS]);

    $this->actingAs($assetManager)
        ->post(route('incidents.refacciones.review', [$incident, $pendingRequest]), [
            'decision' => 'surtir',
        ])
        ->assertSessionHasErrors('decision');

    expect($pendingRequest->fresh()->estado)->toBe('pendiente')
        ->and($refaccion->fresh()->stock)->toBe(0)
        ->and(MovimientoRefaccion::count())->toBe(0);
});
