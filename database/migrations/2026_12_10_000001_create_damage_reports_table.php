<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('damage_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('loan_item_id')->unique()->constrained('loan_items')->cascadeOnDelete();
            $table->foreignId('incident_id')->nullable()->unique()->constrained('incidents')->nullOnDelete();
            $table->foreignId('reported_by_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('description');
            $table->text('reception_notes')->nullable();
            $table->enum('status', [
                'pendiente_asignacion',
                'ticket_generado',
                'en_atencion',
                'resuelto',
            ])->default('pendiente_asignacion');
            $table->timestamp('reported_at');
            $table->timestamp('assigned_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'reported_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('damage_reports');
    }
};
