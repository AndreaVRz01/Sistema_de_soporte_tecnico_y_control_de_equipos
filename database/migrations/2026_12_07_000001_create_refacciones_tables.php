<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refacciones', function (Blueprint $table) {
            $table->id();
            $table->string('nombre', 150);
            $table->string('codigo', 60)->unique();
            $table->text('compatibilidad')->nullable();
            $table->text('descripcion')->nullable();
            $table->unsignedInteger('stock')->default(0);
            $table->enum('estado', ['activa', 'inactiva'])->default('activa');
            $table->timestamps();

            $table->index(['estado', 'stock']);
        });

        Schema::create('solicitudes_refacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('incident_id')->constrained('incidents')->cascadeOnDelete();
            $table->foreignId('refaccion_id')->constrained('refacciones')->restrictOnDelete();
            $table->foreignId('solicitada_por_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('cantidad');
            $table->string('justificacion', 500);
            $table->enum('estado', ['pendiente', 'surtida', 'rechazada'])->default('pendiente');
            $table->foreignId('atendida_por_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('atendida_at')->nullable();
            $table->string('nota_revision', 500)->nullable();
            $table->timestamps();

            $table->index(['incident_id', 'estado']);
            $table->index(['refaccion_id', 'estado']);
        });

        Schema::create('movimientos_refacciones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('refaccion_id')->constrained('refacciones')->restrictOnDelete();
            $table->foreignId('incident_id')->nullable()->constrained('incidents')->nullOnDelete();
            $table->foreignId('solicitud_refaccion_id')->nullable()->constrained('solicitudes_refacciones')->nullOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->enum('tipo', ['entrada', 'salida']);
            $table->unsignedInteger('cantidad');
            $table->string('notas', 500)->nullable();
            $table->timestamps();

            $table->index(['refaccion_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('movimientos_refacciones');
        Schema::dropIfExists('solicitudes_refacciones');
        Schema::dropIfExists('refacciones');
    }
};
