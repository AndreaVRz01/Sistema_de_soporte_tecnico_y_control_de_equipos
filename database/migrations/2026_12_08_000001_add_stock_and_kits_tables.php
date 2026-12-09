<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('equipment', function (Blueprint $table) {
            $table->unsignedInteger('stock')->default(1)->after('image_url')->comment('Stock total de unidades del equipo');
            $table->unsignedInteger('available_stock')->default(1)->after('stock')->comment('Unidades actualmente disponibles para préstamo');
        });

        DB::table('equipment')->update([
            'stock' => 1,
            'available_stock' => DB::raw("CASE WHEN status = 'disponible' THEN 1 ELSE 0 END"),
        ]);

        Schema::create('equipment_kits', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 150);
            $table->text('description')->nullable();
            $table->string('image_url', 500)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('equipment_kit_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_kit_id')->constrained('equipment_kits')->cascadeOnDelete();
            $table->string('label', 120);
            $table->foreignId('equipment_id')->nullable()->constrained('equipment')->nullOnDelete();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('match_keyword', 100)->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->timestamps();

            $table->index('equipment_kit_id');
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->foreignId('equipment_kit_id')->nullable()->after('user_id')->constrained('equipment_kits')->nullOnDelete();
        });

        Schema::table('loan_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->default(1)->after('equipment_id');
        });
    }

    public function down(): void
    {
        Schema::table('loan_items', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });

        Schema::table('loans', function (Blueprint $table) {
            $table->dropConstrainedForeignId('equipment_kit_id');
        });

        Schema::dropIfExists('equipment_kit_items');
        Schema::dropIfExists('equipment_kits');

        Schema::table('equipment', function (Blueprint $table) {
            $table->dropColumn(['stock', 'available_stock']);
        });
    }
};
