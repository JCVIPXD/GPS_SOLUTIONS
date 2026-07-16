<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Habilita la relación real "gps_batches -> gps_points" (ver nota en
     * IMPLEMENTATION.md FASE 2.2: "GpsBatch.points() actualmente es query
     * builder por session_id, no relación real; agregar FK batch_id en
     * gps_points cuando se implementen los Jobs de procesamiento").
     *
     * `ProcessGpsPoints` usa `batch_id IS NULL` para encontrar puntos sin
     * agrupar en un lote; `CleanupOldGpsData` usa `archived_at` para marcar
     * puntos antiguos ya archivados sin necesidad de borrarlos.
     *
     * Nota: no se modifica `GpsBatch::points()` (sigue filtrando por
     * `session_id`) para no romper el comportamiento ya cubierto por
     * `GpsAnalysisServiceTest`/`GpsModelsTest`; queda documentado como
     * mejora pendiente.
     */
    public function up(): void
    {
        Schema::table('gps_points', function (Blueprint $table) {
            $table->foreignUuid('batch_id')
                ->nullable()
                ->after('device_id')
                ->constrained('gps_batches')
                ->nullOnDelete();

            $table->timestamp('archived_at')->nullable()->after('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('gps_points', function (Blueprint $table) {
            $table->dropForeign(['batch_id']);
            $table->dropColumn(['batch_id', 'archived_at']);
        });
    }
};
