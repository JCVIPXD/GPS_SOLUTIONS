<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina índices sueltos que quedaron redundantes frente a los índices
     * compuestos `(empresa_id, ...)` ya existentes: todas las consultas del
     * dominio GPS son tenant-scoped (siempre filtran por `empresa_id`), así
     * que un índice global por columna no aporta y solo agrega overhead de
     * escritura (relevante en `gps_points`, que espera 100M+ filas).
     *
     * - gps_devices.imei: cubierto por unique(empresa_id, imei).
     * - gps_sessions.status: cubierto por index(empresa_id, status).
     * - geofences.status: cubierto por index(empresa_id, status).
     * - gps_points.timestamp: el cleanup usa created_at (server), no
     *   timestamp (dispositivo); ya existe index(session_id, timestamp) e
     *   index(device_id, timestamp) para los queries de ruta.
     * - gps_points.geohash: aún no hay ningún query implementado que lo
     *   use (ni deduplicación ni búsqueda de proximidad). Se mantiene la
     *   columna; indexar cuando exista el caso de uso real (ver hallazgo
     *   M3 del audit FASE 2.0).
     */
    public function up(): void
    {
        Schema::table('gps_devices', function (Blueprint $table) {
            $table->dropIndex(['imei']);
        });

        Schema::table('gps_sessions', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('geofences', function (Blueprint $table) {
            $table->dropIndex(['status']);
        });

        Schema::table('gps_points', function (Blueprint $table) {
            $table->dropIndex(['timestamp']);
            $table->dropIndex(['geohash']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_devices', function (Blueprint $table) {
            $table->index('imei');
        });

        Schema::table('gps_sessions', function (Blueprint $table) {
            $table->index('status');
        });

        Schema::table('geofences', function (Blueprint $table) {
            $table->index('status');
        });

        Schema::table('gps_points', function (Blueprint $table) {
            $table->index('timestamp');
            $table->index('geohash');
        });
    }
};
