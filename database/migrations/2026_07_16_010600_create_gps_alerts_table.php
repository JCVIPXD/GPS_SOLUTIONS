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
        Schema::create('gps_alerts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            // No existe todavia una tabla `vehicles`; se guarda como string flexible.
            $table->string('vehicle_id')->nullable();

            $table->foreignId('gps_point_id')->nullable()->constrained('gps_points')->nullOnDelete();
            $table->foreignUuid('gps_analysis_id')->nullable()->constrained('gps_analyses')->nullOnDelete();

            $table->string('alert_type', 30); // speeding, harsh_braking, hard_turn, geofence_violation, battery_low, signal_lost
            $table->string('severity', 20); // low, medium, high, critical
            $table->text('description');

            $table->boolean('is_acknowledged')->default(false);
            $table->timestamp('acknowledged_at')->nullable();
            $table->string('acknowledged_by')->nullable(); // user email o ID
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['vehicle_id', 'severity', 'created_at']);
            $table->index(['alert_type', 'created_at']);
            $table->index(['empresa_id', 'is_acknowledged', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_alerts');
    }
};
