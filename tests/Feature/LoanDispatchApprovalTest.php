<?php

use App\Models\Category;
use App\Models\Equipment;
use App\Models\Loan;
use App\Models\LoanItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('requires approval before a loan can be dispatched', function (): void {
    $manager = User::factory()->create([
        'role' => User::ROLE_ENCARGADO_PRESTAMOS,
        'status' => 'activo',
    ]);
    $borrower = User::factory()->create(['role' => User::ROLE_USUARIO]);
    $category = Category::create(['name' => 'Préstamos', 'code' => 'DISPATCH']);
    $equipment = Equipment::create([
        'category_id' => $category->id,
        'inventory_code' => 'DISPATCH-001',
        'serial_number' => 'DISPATCH-SN-001',
        'name' => 'Equipo reservado',
        'brand' => 'Marca',
        'model' => 'Modelo',
        'stock' => 1,
        'available_stock' => 0,
        'status' => 'reservado',
        'physical_condition' => 'bueno',
        'location' => 'Almacén',
    ]);
    $loan = Loan::create([
        'folio' => 'PR-DISPATCH-001',
        'user_id' => $borrower->id,
        'purpose' => 'Prueba de autorización previa',
        'expected_return_date' => now()->addDay(),
        'status' => 'solicitado',
    ]);
    LoanItem::create([
        'loan_id' => $loan->id,
        'equipment_id' => $equipment->id,
        'condition_on_loan' => 'bueno',
    ]);

    $this->actingAs($manager)
        ->get(route('loans.index'))
        ->assertOk()
        ->assertSee(route('loans.approve', $loan), false)
        ->assertDontSee(route('loans.dispatch', $loan), false);

    $this->actingAs($manager)
        ->post(route('loans.dispatch', $loan))
        ->assertRedirect()
        ->assertSessionHas('error', 'Solo se pueden entregar préstamos aprobados.');

    expect($loan->fresh()->status)->toBe('solicitado')
        ->and($loan->fresh()->dispatched_by_id)->toBeNull()
        ->and($equipment->fresh()->status)->toBe('reservado')
        ->and($equipment->fresh()->available_stock)->toBe(0);

    $this->actingAs($manager)
        ->post(route('loans.approve', $loan))
        ->assertRedirect();

    $this->actingAs($manager)
        ->post(route('loans.dispatch', $loan))
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($loan->fresh()->status)->toBe('entregado')
        ->and($loan->fresh()->dispatched_by_id)->toBe($manager->id)
        ->and($equipment->fresh()->status)->toBe('prestado');
});
