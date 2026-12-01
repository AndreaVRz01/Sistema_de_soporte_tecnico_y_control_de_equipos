<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE sanctions DROP CONSTRAINT IF EXISTS sanctions_sanction_type_check');
        }

        Schema::table('sanctions', function (Blueprint $table) {
            $table->string('sanction_type', 50)
                ->default('advertencia')
                ->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('sanctions', function (Blueprint $table) {
            $table->string('sanction_type', 50)
                ->default('suspension_temporal')
                ->change();
        });
    }
};
