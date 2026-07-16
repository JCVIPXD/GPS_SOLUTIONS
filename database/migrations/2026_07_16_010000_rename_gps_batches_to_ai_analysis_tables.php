<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * `gps_batches` / `gps_analyses` fueron nombres provisionales usados por el
     * prototipo de envio de rutas GPS a la API de Batches de Anthropic
     * (ver App\Jobs\ProcessGPSBatch). Se liberan esos nombres para el dominio
     * real de seguimiento GPS (FASE 2.0) y se renombra esta funcionalidad a
     * `ai_analysis_batches` / `ai_analysis_results`, que describe mejor su
     * propósito (analisis vía IA, no telemetría GPS).
     */
    public function up(): void
    {
        Schema::rename('gps_batches', 'ai_analysis_batches');
        Schema::rename('gps_analyses', 'ai_analysis_results');

        Schema::table('ai_analysis_results', function (Blueprint $table) {
            $table->renameColumn('gps_batch_id', 'batch_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('ai_analysis_results', function (Blueprint $table) {
            $table->renameColumn('batch_id', 'gps_batch_id');
        });

        Schema::rename('ai_analysis_results', 'gps_analyses');
        Schema::rename('ai_analysis_batches', 'gps_batches');
    }
};
