<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\EquipmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;

uses(RefreshDatabase::class);

function managedEquipment(): Equipment
{
    $category = Category::create(['name' => 'Inventario', 'code' => 'INV']);

    return Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'INV-001',
        'serial_number' => 'INV-SERIAL-001',
        'name' => 'Laptop institucional',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'status' => 'disponible',
        'physical_condition' => 'bueno',
        'location' => 'Laboratorio A',
    ]);
}

it('allows authorized asset managers to view, edit, deactivate and reactivate assets', function (string $role): void {
    $actor = User::factory()->create(['role' => $role]);
    $equipment = managedEquipment();

    $this->actingAs($actor)
        ->get(route('equipment.index'))
        ->assertOk()
        ->assertSee('Refacciones')
        ->assertSee('Registrar Activo')
        ->assertSee('Editar activo')
        ->assertSee('Desactivar activo')
        ->assertSee('modalAssetDetails')
        ->assertSee('aria-modal="true"', false)
        ->assertSee('Escape')
        ->assertSee('Excelente')
        ->assertSee('Bueno')
        ->assertSee('Regular')
        ->assertSee('Malo')
        ->assertDontSee('alert(');

    $this->actingAs($actor)
        ->getJson(route('equipment.show', $equipment))
        ->assertOk()
        ->assertJsonPath('physical_condition', 'bueno');

    $this->actingAs($actor)
        ->put(route('equipment.update', $equipment), [
            'category_id' => $equipment->category_id,
            'inventory_code' => $equipment->inventory_code,
            'serial_number' => $equipment->serial_number,
            'name' => 'Laptop actualizada',
            'brand' => $equipment->brand,
            'model' => $equipment->model,
            'status' => 'disponible',
            'physical_condition' => 'excelente',
            'location' => $equipment->location,
            'acquisition_date' => null,
            'image_url' => null,
            'specifications' => null,
            'notes' => null,
        ])
        ->assertRedirect(route('equipment.index'));

    expect($equipment->fresh()->physical_condition)->toBe('excelente');

    $this->actingAs($actor)
        ->patch(route('equipment.deactivate', $equipment))
        ->assertRedirect(route('equipment.index'));

    expect($equipment->fresh()->status)->toBe('baja')
        ->and(Equipment::count())->toBe(1);

    $this->actingAs($actor)
        ->get(route('equipment.index'))
        ->assertOk()
        ->assertSee('Reactivar activo');

    $this->actingAs($actor)
        ->patch(route('equipment.reactivate', $equipment))
        ->assertRedirect(route('equipment.index'));

    expect($equipment->fresh()->status)->toBe('disponible')
        ->and(Equipment::count())->toBe(1);

    $this->actingAs($actor)
        ->post(route('equipment.store'), [
            'category_id' => $equipment->category_id,
            'name' => 'Proyector de prueba',
            'brand' => 'Marca',
            'model' => 'Modelo 2',
            'serial_number' => 'INV-SERIAL-002',
            'physical_condition' => 'regular',
            'location' => 'Laboratorio B',
        ])
        ->assertRedirect(route('equipment.index'));

    expect(Equipment::count())->toBe(2);
})->with([
    'Administrador' => [User::ROLE_ADMIN],
    'Supervisor' => [User::ROLE_SUPERVISOR],
    'Encargado de activos' => [User::ROLE_ENCARGADO_ACTIVOS],
]);

it('denies asset write actions to roles outside the asset team and exposes no delete route', function (): void {
    $unauthorized = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $equipment = managedEquipment();

    $this->actingAs($unauthorized)->get(route('equipment.index'))->assertForbidden();
    $this->actingAs($unauthorized)->put(route('equipment.update', $equipment), [])->assertForbidden();
    $this->actingAs($unauthorized)->patch(route('equipment.deactivate', $equipment))->assertForbidden();
    $this->actingAs($unauthorized)->patch(route('equipment.reactivate', $equipment))->assertForbidden();

    expect(Route::has('equipment.destroy'))->toBeFalse()
        ->and($equipment->fresh())->not->toBeNull();
});

it('allows the supervisor through the equipment service authorization', function (): void {
    $supervisor = User::factory()->create(['role' => User::ROLE_SUPERVISOR]);
    $category = Category::create(['name' => 'Inventario', 'code' => 'INV']);
    $service = new EquipmentService(new ActivityLogService);

    $equipment = $service->create($supervisor, [
        'category_id' => $category->id,
        'inventory_code' => 'INV-SUP-001',
        'serial_number' => 'INV-SUP-SERIAL-001',
        'name' => 'Equipo de supervisor',
        'brand' => 'Marca',
        'model' => 'Modelo',
    ]);

    expect($equipment->exists)->toBeTrue();
});
