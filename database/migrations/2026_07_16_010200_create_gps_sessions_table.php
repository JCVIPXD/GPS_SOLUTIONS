<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('gps_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            // No existe todavia una tabla `vehicles`; se guarda como string
            // flexible hasta que dicho modulo exista (ver ARCHITECTURE_GPS_DETAILED.md).
            $table->string('vehicle_id')->nullable();

            $table->foreignId('device_id')->constrained('gps_devices')->cascadeOnDelete();

            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->string('status', 20)->default('active'); // active, paused, ended
            $table->unsignedInteger('total_points')->default(0);
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['vehicle_id', 'started_at']);
            $table->index(['empresa_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_sessions');
    }
};
