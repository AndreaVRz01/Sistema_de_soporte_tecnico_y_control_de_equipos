<?php

use App\Models\MovimientoRefaccion;
use App\Models\Refaccion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('seeds sample refacciones with opening movements only once', function (): void {
    $this->seed(DatabaseSeeder::class);

    $ssd = Refaccion::query()->where('codigo', 'SSD-NVME-512')->firstOrFail();
    $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
    $ssd->decrement('stock', 5);
    MovimientoRefaccion::create([
        'refaccion_id' => $ssd->id,
        'user_id' => $admin->id,
        'tipo' => 'salida',
        'cantidad' => 5,
        'notas' => 'Consumo de prueba',
    ]);
    $this->seed(DatabaseSeeder::class);

    expect(Refaccion::count())->toBe(4)
        ->and(MovimientoRefaccion::count())->toBe(5)
        ->and($ssd->fresh()->stock)->toBe(3);

    $this->assertDatabaseHas('movimientos_refacciones', [
        'refaccion_id' => $ssd->id,
        'user_id' => $admin->id,
        'tipo' => 'entrada',
        'cantidad' => 8,
        'notas' => 'Existencia inicial de demostración',
    ]);
});
