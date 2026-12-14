<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Models\Loan;
use App\Models\User;
use App\Services\KitInventoryService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function setupCatalogKitsScenario(): array
{
    $laptops = Category::create(['name' => 'Laptops y Computadoras', 'code' => 'LAP', 'is_active' => true]);
    $projectors = Category::create(['name' => 'Proyectores y Pantallas', 'code' => 'PROY', 'is_active' => true]);
    $peripherals = Category::create(['name' => 'Accesorios y Cables', 'code' => 'PER', 'is_active' => true]);

    $laptop = Equipment::create([
        'category_id' => $laptops->id,
        'inventory_code' => 'ACT-LAP-100',
        'serial_number' => 'SN-LAP-100',
        'name' => 'Laptop Dell Latitude',
        'brand' => 'Dell',
        'model' => '5420',
        'stock' => 1,
        'available_stock' => 1,
        'status' => 'disponible',
    ]);

    $projector = Equipment::create([
        'category_id' => $projectors->id,
        'inventory_code' => 'ACT-PROY-100',
        'serial_number' => 'SN-PROY-100',
        'name' => 'Cañón Epson PowerLite',
        'brand' => 'Epson',
        'model' => 'E20',
        'stock' => 2,
        'available_stock' => 2,
        'status' => 'disponible',
    ]);

    $hdmi = Equipment::create([
        'category_id' => $peripherals->id,
        'inventory_code' => 'ACT-PER-100',
        'serial_number' => 'SN-HDMI-100',
        'name' => 'Cable HDMI 2m',
        'brand' => 'Ugreen',
        'model' => 'HD104',
        'stock' => 4,
        'available_stock' => 4,
        'status' => 'disponible',
    ]);

    $kitSimple = EquipmentKit::create([
        'code' => 'KIT-PRES-001',
        'name' => 'Kit Presentación',
        'description' => 'Cañón proyector y cable HDMI.',
        'is_active' => true,
    ]);
    $kitSimple->items()->createMany([
        ['label' => 'Cañón', 'category_id' => $projectors->id, 'quantity' => 1],
        ['label' => 'Cable HDMI', 'category_id' => $peripherals->id, 'match_keyword' => 'HDMI', 'quantity' => 1],
    ]);

    $kitComplete = EquipmentKit::create([
        'code' => 'KIT-COMP-001',
        'name' => 'Kit Presentación Completa',
        'description' => 'Laptop, cañón proyector y cable HDMI.',
        'is_active' => true,
    ]);
    $kitComplete->items()->createMany([
        ['label' => 'Laptop', 'category_id' => $laptops->id, 'quantity' => 1],
        ['label' => 'Cañón', 'category_id' => $projectors->id, 'quantity' => 1],
        ['label' => 'Cable HDMI', 'category_id' => $peripherals->id, 'match_keyword' => 'HDMI', 'quantity' => 1],
    ]);

    return compact('laptops', 'projectors', 'peripherals', 'laptop', 'projector', 'hdmi', 'kitSimple', 'kitComplete');
}

it('muestra el stock de los equipos y marca agotado el kit completo cuando todas las laptops están prestadas', function (): void {
    $data = setupCatalogKitsScenario();
    $service = app(KitInventoryService::class);

    // Al inicio ambos kits están completos y disponibles
    $simpleEval = $service->evaluateKit($data['kitSimple']);
    $completeEval = $service->evaluateKit($data['kitComplete']);

    expect($simpleEval['is_available'])->toBeTrue()
        ->and($simpleEval['available_kits'])->toBe(2)
        ->and($completeEval['is_available'])->toBeTrue()
        ->and($completeEval['available_kits'])->toBe(1);

    $this->get(route('public.catalog'))
        ->assertOk()
        ->assertSee('Kit Presentación')
        ->assertSee('Kit Presentación Completa')
        ->assertDontSee('4 / 4 unidades')
        ->assertDontSee('unidades disponibles')
        ->assertDontSee('kits disponibles')
        ->assertDontSee('kits completos disponibles')
        ->assertDontSee('4 disp.');

    $portalUser = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ALUMNO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    $this->actingAs($portalUser)
        ->get(route('portal.catalog'))
        ->assertOk()
        ->assertSee('Kit Presentación')
        ->assertSee('Kit Presentación Completa')
        ->assertSee('4 / 4 unidades')
        ->assertSee('2 de 2 kits completos disponibles')
        ->assertSee('4 disp.');

    auth()->logout();

    // Prestar la única laptop disponible
    $data['laptop']->reserveUnits(1, 'prestado');

    $simpleAfter = $service->evaluateKit($data['kitSimple']);
    $completeAfter = $service->evaluateKit($data['kitComplete']);

    expect($simpleAfter['is_available'])->toBeTrue()
        ->and($completeAfter['is_available'])->toBeFalse()
        ->and($completeAfter['available_kits'])->toBe(0)
        ->and($completeAfter['missing_components'])->toContain('Laptop');

    $this->get(route('public.catalog'))
        ->assertOk()
        ->assertSee('Agotado por falta de:')
        ->assertSee('Laptop');

    // Devolver la laptop restablece el kit completo
    $data['laptop']->releaseUnits(1);
    expect($service->evaluateKit($data['kitComplete'])['is_available'])->toBeTrue();
});

it('permite solicitar un kit completo desde el catálogo descontando el stock de cada componente y bloquea si está agotado', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 12, 8, 10, 0, 0, config('app.timezone')));
    $data = setupCatalogKitsScenario();

    $user = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ALUMNO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    $this->actingAs($user)
        ->post(route('portal.catalog.request'), [
            'kit_id' => $data['kitComplete']->id,
            'purpose' => 'Exposición final',
            'location_of_use' => 'Auditorio',
            'expected_return_date' => '2026-12-09T12:00',
        ])
        ->assertRedirect(route('portal.catalog'))
        ->assertSessionHas('success');

    $loan = Loan::with('items')->latest('id')->firstOrFail();

    expect($loan->equipment_kit_id)->toBe($data['kitComplete']->id)
        ->and($loan->items)->toHaveCount(3)
        ->and($data['laptop']->fresh()->available_stock)->toBe(0)
        ->and($data['laptop']->fresh()->status)->toBe('reservado')
        ->and($data['projector']->fresh()->available_stock)->toBe(1)
        ->and($data['projector']->fresh()->status)->toBe('disponible')
        ->and($data['hdmi']->fresh()->available_stock)->toBe(3);

    // Intentar pedir otro Kit Presentación Completa falla porque ya no hay laptops
    $this->actingAs($user)
        ->post(route('portal.catalog.request'), [
            'kit_id' => $data['kitComplete']->id,
            'purpose' => 'Segunda exposición',
            'location_of_use' => 'Aula 2',
            'expected_return_date' => '2026-12-09T13:00',
        ])
        ->assertRedirect()
        ->assertSessionHas('error');

    Carbon::setTestNow();
});

it('permite administrar stock de activos y gestionar kits desde la consola de activos', function (): void {
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN]);
    $category = Category::create(['name' => 'Accesorios', 'code' => 'PER', 'is_active' => true]);

    $this->actingAs($admin)
        ->post(route('equipment.store'), [
            'category_id' => $category->id,
            'name' => 'Cable HDMI 3m',
            'brand' => 'Steren',
            'model' => 'HDMI-3M',
            'serial_number' => 'SN-STEREN-3M',
            'location' => 'Almacén Central',
            'physical_condition' => 'excelente',
            'stock' => 6,
        ])
        ->assertRedirect(route('equipment.index'));

    $cable = Equipment::where('serial_number', 'SN-STEREN-3M')->firstOrFail();
    expect($cable->stock)->toBe(6)
        ->and($cable->available_stock)->toBe(6);

    $this->actingAs($admin)
        ->post(route('kits.store'), [
            'name' => 'Kit Básico HDMI',
            'code' => 'KIT-BAS-01',
            'components' => [
                [
                    'label' => 'Cable HDMI',
                    'category_id' => $category->id,
                    'match_keyword' => 'HDMI',
                    'quantity' => 2,
                ],
            ],
        ])
        ->assertRedirect(route('kits.index'));

    $kit = EquipmentKit::where('code', 'KIT-BAS-01')->firstOrFail();
    expect(app(KitInventoryService::class)->evaluateKit($kit)['available_kits'])->toBe(3);
});
