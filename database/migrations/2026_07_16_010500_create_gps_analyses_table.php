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
        Schema::create('gps_analyses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignUuid('batch_id')->constrained('gps_batches')->cascadeOnDelete();
            $table->foreignUuid('session_id')->nullable()->constrained('gps_sessions')->nullOnDelete();

            // No existe todavia una tabla `vehicles`; se guarda como string flexible.
            $table->string('vehicle_id')->nullable();

            $table->decimal('distance_km', 12, 4);
            $table->unsignedInteger('duration_seconds');
            $table->decimal('avg_speed_kmh', 6, 2);
            $table->decimal('max_speed_kmh', 6, 2);
            $table->decimal('min_speed_kmh', 6, 2);
            $table->unsignedInteger('stops_count');
            $table->unsignedInteger('stops_duration_seconds');
            $table->json('anomalies');

            $table->dateTime('started_at');
            $table->dateTime('ended_at');

            $table->timestamps();

            $table->index(['vehicle_id', 'created_at']);
            $table->index('batch_id');
            $table->index(['empresa_id', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_analyses');
    }
};
