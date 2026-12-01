<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function portalCatalogEquipment(string $code, string $name): Equipment
{
    $category = Category::firstOrCreate(
        ['code' => 'PORTAL'],
        ['name' => 'Equipos de prueba']
    );

    return Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => $code,
        'serial_number' => 'SN-' . $code,
        'name' => $name,
        'brand' => 'Marca',
        'model' => 'Modelo',
        'status' => 'disponible',
        'physical_condition' => 'bueno',
        'location' => 'Laboratorio 1',
    ]);
}

it('permite al encargado de préstamos consultar disponibilidad sin acceso de escritura al inventario', function (): void {
    $manager = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS]);
    $requester = User::factory()->create(['role' => User::ROLE_USUARIO]);
    $available = portalCatalogEquipment('PORTAL-AVAILABLE', 'Equipo libre');
    $pending = portalCatalogEquipment('PORTAL-PENDING', 'Equipo solicitado');

    $loan = Loan::create([
        'folio' => 'PR-2026-8001',
        'user_id' => $requester->id,
        'purpose' => 'Prueba de disponibilidad',
        'expected_return_date' => now()->addDays(2),
        'status' => 'solicitado',
    ]);
    LoanItem::create([
        'loan_id' => $loan->id,
        'equipment_id' => $pending->id,
        'condition_on_loan' => 'bueno',
    ]);

    $this->actingAs($manager)
        ->get(route('equipment.availability'))
        ->assertOk()
        ->assertSee($available->inventory_code)
        ->assertSee($pending->inventory_code)
        ->assertSee('Solicitud en curso')
        ->assertSee('Disponibles')
        ->assertSee('En revisión');

    $this->actingAs($manager)->get(route('equipment.index'))->assertForbidden();
    $this->actingAs($manager)->post(route('equipment.store'), [])->assertForbidden();
});

it('renderiza el catálogo dentro del portal autenticado y mantiene el catálogo público para visitantes', function (string $userType): void {
    $user = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'user_type' => $userType,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);
    portalCatalogEquipment('PORTAL-CATALOG-001', 'Equipo de catálogo');

    $this->actingAs($user)
        ->get(route('portal.catalog'))
        ->assertOk()
        ->assertSee('private-side-drawer', false)
        ->assertDontSee('public-footer', false)
        ->assertSee('Solicitar préstamo')
        ->assertSee(route('portal.catalog.request'), false);

    auth()->logout();

    $this->get(route('public.catalog'))
        ->assertOk()
        ->assertSee('public-footer', false)
        ->assertDontSee('private-side-drawer', false)
        ->assertSee('Iniciar sesión para solicitar');
})->with([
    'alumno' => [User::TYPE_ALUMNO],
    'maestro' => [User::TYPE_DOCENTE],
]);

it('devuelve al alumno al catálogo interno después de solicitar un préstamo', function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 26, 10, 0, 0, config('app.timezone')));
    $user = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ALUMNO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);
    $equipment = portalCatalogEquipment('PORTAL-REQUEST-001', 'Equipo solicitable');

    $this->actingAs($user)
        ->post(route('portal.catalog.request'), [
            'equipment_id' => $equipment->id,
            'purpose' => 'Práctica de laboratorio',
            'location_of_use' => 'Laboratorio 1',
            'expected_return_date' => '2026-11-28T11:30',
        ])
        ->assertRedirect(route('portal.catalog'));

    Carbon::setTestNow();
});
