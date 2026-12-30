<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Equipment;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class EquipmentStockInvariantTest extends TestCase
{
    use RefreshDatabase;

    private function createEquipment(int $stock = 2, int $availableStock = 2): Equipment
    {
        $category = Category::create([
            'code' => 'TEST-' . uniqid(),
            'name' => 'Categoría Prueba',
        ]);

        return Equipment::create([
            'category_id' => $category->id,
            'inventory_code' => 'EQ-' . uniqid(),
            'name' => 'Equipo de Prueba',
            'stock' => $stock,
            'available_stock' => $availableStock,
            'status' => $availableStock > 0 ? 'disponible' : 'reservado',
            'functional_status' => 'funcional',
            'physical_condition' => 'bueno',
        ]);
    }

    public function test_cannot_reserve_units_above_available_stock(): void
    {
        $equipment = $this->createEquipment(stock: 2, availableStock: 1);

        $this->expectException(ValidationException::class);

        try {
            $equipment->reserveUnits(2);
        } finally {
            $equipment->refresh();
            $this->assertSame(1, $equipment->available_stock);
            $this->assertSame('disponible', $equipment->status);
        }
    }

    public function test_release_units_never_exceeds_total_stock(): void
    {
        $equipment = $this->createEquipment(stock: 3, availableStock: 2);

        $equipment->releaseUnits(5);
        $equipment->refresh();

        $this->assertSame(3, $equipment->available_stock);
        $this->assertSame(3, $equipment->stock);
        $this->assertSame('disponible', $equipment->status);
    }

    public function test_concurrent_reservations_cannot_drive_stock_negative(): void
    {
        $equipment = $this->createEquipment(stock: 1, availableStock: 1);

        // First reservation succeeds and depletes stock.
        $equipment->reserveUnits(1, 'reservado');
        $equipment->refresh();
        $this->assertSame(0, $equipment->available_stock);
        $this->assertSame('reservado', $equipment->status);

        // Second competing reservation must fail without going negative.
        $this->expectException(ValidationException::class);
        $equipment->reserveUnits(1, 'reservado');
    }

    public function test_database_constraint_blocks_available_stock_exceeding_stock(): void
    {
        $equipment = $this->createEquipment(stock: 2, availableStock: 2);

        $this->expectException(QueryException::class);

        DB::table('equipment')
            ->where('id', $equipment->id)
            ->update(['available_stock' => 3]);
    }
}
