<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Restaura el índice de `geohash`, eliminado por
     * `2026_07_16_011100_optimize_gps_indices` bajo el supuesto (falso) de
     * que ningún query lo usaba: `GpsDataService::isDuplicate()` filtra por
     * `geohash LIKE 'prefijo%'` en cada ingesta de puntos, así que sin
     * índice esa consulta hace un full scan de `gps_points` (100M+ filas
     * esperadas, ver hallazgo C1 del audit FASE 2.1).
     *
     * Se restaura como índice compuesto `(empresa_id, device_id, geohash,
     * timestamp)` en lugar del índice suelto original: cubre exactamente
     * el patrón de `isDuplicate()` tras el fix del hallazgo A1
     * (empresa_id + device_id + geohash prefix + timestamp), habilitando
     * también el filtro multi-tenant añadido en ese método.
     */
    public function up(): void
    {
        Schema::table('gps_points', function (Blueprint $table) {
            $table->index(
                ['empresa_id', 'device_id', 'geohash', 'timestamp'],
                'gps_points_empresa_device_geohash_timestamp_index'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_points', function (Blueprint $table) {
            $table->dropIndex('gps_points_empresa_device_geohash_timestamp_index');
        });
    }
};
