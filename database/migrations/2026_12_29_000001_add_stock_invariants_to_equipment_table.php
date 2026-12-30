<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Sanitize any existing rows before enforcing invariants.
        DB::table('equipment')->where('stock', '<', 1)->update(['stock' => 1]);
        DB::table('equipment')->where('available_stock', '<', 0)->update(['available_stock' => 0]);
        DB::table('equipment')
            ->whereColumn('available_stock', '>', 'stock')
            ->update(['available_stock' => DB::raw('stock')]);

        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_equipment_stock_check_insert
                BEFORE INSERT ON equipment
                FOR EACH ROW
                WHEN NEW.stock < 1 OR NEW.available_stock < 0 OR NEW.available_stock > NEW.stock
                BEGIN
                    SELECT RAISE(ABORT, 'Stock invariant violated: available_stock must be between 0 and stock, and stock >= 1');
                END;
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER IF NOT EXISTS trg_equipment_stock_check_update
                BEFORE UPDATE ON equipment
                FOR EACH ROW
                WHEN NEW.stock < 1 OR NEW.available_stock < 0 OR NEW.available_stock > NEW.stock
                BEGIN
                    SELECT RAISE(ABORT, 'Stock invariant violated: available_stock must be between 0 and stock, and stock >= 1');
                END;
            SQL);

            return;
        }

        if (in_array($driver, ['pgsql', 'mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE equipment ADD CONSTRAINT chk_equipment_stock_positive CHECK (stock >= 1)');
            DB::statement('ALTER TABLE equipment ADD CONSTRAINT chk_equipment_available_stock_non_negative CHECK (available_stock >= 0)');
            DB::statement('ALTER TABLE equipment ADD CONSTRAINT chk_equipment_available_lte_stock CHECK (available_stock <= stock)');
        }
    }

    public function down(): void
    {
        $driver = DB::getDriverName();

        if ($driver === 'sqlite') {
            DB::unprepared('DROP TRIGGER IF EXISTS trg_equipment_stock_check_insert');
            DB::unprepared('DROP TRIGGER IF EXISTS trg_equipment_stock_check_update');

            return;
        }

        if ($driver === 'pgsql') {
            DB::statement('ALTER TABLE equipment DROP CONSTRAINT IF EXISTS chk_equipment_stock_positive');
            DB::statement('ALTER TABLE equipment DROP CONSTRAINT IF EXISTS chk_equipment_available_stock_non_negative');
            DB::statement('ALTER TABLE equipment DROP CONSTRAINT IF EXISTS chk_equipment_available_lte_stock');

            return;
        }

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement('ALTER TABLE equipment DROP CHECK chk_equipment_stock_positive');
            DB::statement('ALTER TABLE equipment DROP CHECK chk_equipment_available_stock_non_negative');
            DB::statement('ALTER TABLE equipment DROP CHECK chk_equipment_available_lte_stock');
        }
    }
};
