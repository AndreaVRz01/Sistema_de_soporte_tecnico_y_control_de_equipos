<?php

use App\Models\Category;
use App\Models\DamageReport;
use App\Models\Equipment;
use App\Models\EquipmentKit;
use App\Models\Incident;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('el encargado de préstamos solo levanta reporte de daño en devolución y supervisor/admin levantan el ticket y asignan técnico', function (): void {
    $encargado = User::factory()->create(['role' => User::ROLE_ENCARGADO_PRESTAMOS, 'status' => 'activo']);
    $supervisor = User::factory()->create(['role' => User::ROLE_SUPERVISOR, 'status' => 'activo']);
    $admin = User::factory()->create(['role' => User::ROLE_ADMIN, 'status' => 'activo']);
    $encargadoActivos = User::factory()->create(['role' => User::ROLE_ENCARGADO_ACTIVOS, 'status' => 'activo']);
    $technician = User::factory()->create(['role' => User::ROLE_TECNICO, 'status' => 'activo']);
    $borrower = User::factory()->create(['role' => User::ROLE_USUARIO, 'status' => 'activo']);

    $category = Category::create(['name' => 'Laptops', 'code' => 'LAP', 'is_active' => true]);
    $equipment = Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'LAP-RET-001',
        'serial_number' => 'SN-LAP-RET-001',
        'name' => 'Laptop Lenovo ThinkPad',
        'brand' => 'Lenovo',
        'model' => 'T14',
        'stock' => 1,
        'available_stock' => 0,
        'status' => 'prestado',
        'physical_condition' => 'bueno',
        'location' => 'Almacén Central',
    ]);

    $loan = Loan::create([
        'folio' => 'PR-2026-9001',
        'user_id' => $borrower->id,
        'purpose' => 'Práctica de laboratorio',
        'expected_return_date' => now()->addDay(),
        'status' => 'entregado',
    ]);

    $loanItem = LoanItem::create([
        'loan_id' => $loan->id,
        'equipment_id' => $equipment->id,
        'quantity' => 1,
        'condition_on_loan' => 'bueno',
    ]);

    // 1. El encargado registra la devolución dañada: NO crea ticket ni asigna técnico, solo reporte de daño
    $this->actingAs($encargado)
        ->post(route('loans.return', $loan), [
            'items' => [[
                'loan_item_id' => $loanItem->id,
                'condition_on_return' => 'dañado',
                'notes_on_return' => 'Bisagra fracturada al entregar',
            ]],
        ])
        ->assertRedirect(route('loans.index'))
        ->assertSessionHas('success');

    expect(Incident::count())->toBe(0)
        ->and(DamageReport::count())->toBe(1);

    $report = DamageReport::firstOrFail();
    expect($report->status)->toBe(DamageReport::STATUS_PENDING)
        ->and($report->reported_by_id)->toBe($encargado->id)
        ->and($report->equipment_id)->toBe($equipment->id)
        ->and($supervisor->notifications()->count())->toBe(1)
        ->and($admin->notifications()->count())->toBe(1);

    // 2. El encargado de préstamos, técnico y encargado de activos NO pueden convertir el reporte en ticket
    $payload = [
        'title' => 'Reparación de bisagra',
        'description' => 'Se requiere reemplazo de bisagra y revisión de pantalla.',
        'type' => 'daño_fisico',
        'priority' => 'alta',
        'assigned_technician_id' => $technician->id,
    ];

    $this->actingAs($encargado)
        ->post(route('incidents.damage-reports.create-ticket', $report), $payload)
        ->assertForbidden();

    $this->actingAs($technician)
        ->post(route('incidents.damage-reports.create-ticket', $report), $payload)
        ->assertForbidden();

    $this->actingAs($encargadoActivos)
        ->post(route('incidents.damage-reports.create-ticket', $report), $payload)
        ->assertForbidden();

    // 3. El supervisor ve el reporte en /tickets y levanta el ticket asignando técnico
    $this->actingAs($supervisor)
        ->get(route('incidents.index'))
        ->assertOk()
        ->assertSee($report->report_code)
        ->assertSee('Bisagra fracturada al entregar');

    $this->actingAs($supervisor)
        ->post(route('incidents.damage-reports.create-ticket', $report), $payload)
        ->assertRedirect(route('incidents.index'))
        ->assertSessionHas('success');

    $incident = Incident::firstOrFail();
    $report->refresh();

    expect($incident->equipment_id)->toBe($equipment->id)
        ->and($incident->assigned_technician_id)->toBe($technician->id)
        ->and($incident->status)->toBe('asignado')
        ->and($report->status)->toBe(DamageReport::STATUS_TICKET_CREATED)
        ->and($report->incident_id)->toBe($incident->id)
        ->and($report->reviewed_by_id)->toBe($supervisor->id)
        ->and($report->assigned_by_id)->toBe($supervisor->id)
        ->and($report->assigned_at)->not->toBeNull();
});

it('oculta stock, unidades y cantidades de kits en la página pública y las mantiene visibles solo en privado', function (): void {
    $category = Category::create(['name' => 'Proyectores', 'code' => 'PROY', 'is_active' => true]);
    $equipment = Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'PROY-PRIV-001',
        'serial_number' => 'SN-PROY-PRIV-001',
        'name' => 'Proyector Epson Privado',
        'brand' => 'Epson',
        'model' => 'X49',
        'stock' => 7,
        'available_stock' => 5,
        'status' => 'disponible',
        'physical_condition' => 'bueno',
        'location' => 'Bodega A',
    ]);

    $kit = EquipmentKit::create([
        'code' => 'KIT-PRIV-01',
        'name' => 'Kit Aula Privado',
        'description' => 'Kit de proyección para pruebas de visibilidad.',
        'is_active' => true,
    ]);
    $kit->items()->create([
        'label' => 'Proyector Epson',
        'category_id' => $category->id,
        'quantity' => 1,
    ]);

    // Visitante en página pública: NO ve stock, unidades ni cantidades de kits
    $this->get(route('public.catalog'))
        ->assertOk()
        ->assertSee('Proyector Epson')
        ->assertSee('Kit Aula Privado')
        ->assertDontSee('5 unidades disponibles')
        ->assertDontSee('1/1 kits disponibles')
        ->assertDontSee('1 de 1 kit completo disponible')
        ->assertDontSee('5 kits')
        ->assertDontSee('5 disp.')
        ->assertDontSee('5 / 7 unidades')
        ->assertDontSee('Stock disponible:');

    // Endpoint JSON público sin autenticar: NO expone stock ni available_stock
    $this->getJson(route('public.catalog.show', $equipment))
        ->assertOk()
        ->assertJsonMissingPath('stock')
        ->assertJsonMissingPath('available_stock');

    // Usuario autenticado en el catálogo privado (/mi/catalogo): SÍ ve cantidades privadas
    $user = User::factory()->create([
        'role' => User::ROLE_USUARIO,
        'user_type' => User::TYPE_ALUMNO,
        'status' => 'activo',
        'registration_status' => User::REGISTRATION_APPROVED,
    ]);

    $this->actingAs($user)
        ->get(route('portal.catalog'))
        ->assertOk()
        ->assertSee('5 unidades disponibles')
        ->assertSee('1/1 kits disponibles')
        ->assertSee('1 de 1 kit completo disponible')
        ->assertSee('5 kits')
        ->assertSee('5 disp.')
        ->assertSee('5 / 7 unidades')
        ->assertSee('Stock disponible:');

    // Endpoint JSON autenticado: SÍ incluye stock y available_stock
    $this->actingAs($user)
        ->getJson(route('public.catalog.show', $equipment))
        ->assertOk()
        ->assertJsonPath('stock', 7)
        ->assertJsonPath('available_stock', 5);
});
