<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Tabla más crítica del módulo GPS: se esperan 100M+ registros. Usa PK
     * BIGINT autoincremental (no UUID) para minimizar el tamaño de índice, y
     * concentra los índices compuestos que necesitan los queries de rutas,
     * deduplicación y auditoría (ver ARCHITECTURE_GPS_DETAILED.md).
     */
    public function up(): void
    {
        Schema::create('gps_points', function (Blueprint $table) {
            $table->id();

            // Sin cascadeOnDelete: los puntos GPS se conservan para auditoría
            // aunque la empresa se elimine légicamente (soft delete).
            $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();

            $table->foreignUuid('session_id')->constrained('gps_sessions')->cascadeOnDelete();
            $table->foreignId('device_id')->constrained('gps_devices')->cascadeOnDelete();

            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->decimal('speed', 6, 2)->nullable(); // km/h
            $table->decimal('accuracy', 7, 2)->nullable(); // metros
            $table->decimal('heading', 6, 2)->nullable(); // 0-360 grados
            $table->decimal('altitude', 10, 2)->nullable(); // metros sobre el nivel del mar
            $table->string('geohash', 12)->nullable();

            $table->dateTime('timestamp'); // cuando fue capturado el punto

            // Puntos GPS inmutables: solo created_at, sin updated_at.
            $table->timestamp('created_at')->useCurrent();

            $table->index(['session_id', 'timestamp']);
            $table->index(['device_id', 'timestamp']);
            $table->index(['empresa_id', 'created_at']);
            $table->index('geohash');
            $table->index('timestamp');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_points');
    }
};
