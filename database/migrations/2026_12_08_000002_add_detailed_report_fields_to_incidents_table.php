<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->timestamp('occurred_at')->nullable()->after('reported_at');
            $table->string('affected_area', 150)->nullable()->after('occurred_at');
            $table->enum('reproducible', ['si', 'no', 'no_aplica'])->default('no_aplica')->after('affected_area');
            $table->text('impact')->nullable()->after('reproducible');
            $table->json('evidence_paths')->nullable()->after('impact');
        });
    }

    public function down(): void
    {
        Schema::table('incidents', function (Blueprint $table) {
            $table->dropColumn(['occurred_at', 'affected_area', 'reproducible', 'impact', 'evidence_paths']);
        });
    }
};
