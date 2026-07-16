<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabla para rastrear los lotes enviados a Anthropic
        Schema::create('gps_batches', function (Blueprint $table) {
            $table->id();
            $table->string('anthropic_batch_id')->unique(); // ID devuelto por API
            $table->string('status')->default('pending'); // pending, processing, completed, failed
            $table->integer('total_requests')->default(0);
            $table->integer('processed_count')->default(0);
            $table->json('results_summary')->nullable(); // Resumen rápido
            $table->timestamps();
        });

        // Tabla para guardar el análisis de cada punto GPS
        Schema::create('gps_analyses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gps_batch_id')->constrained('gps_batches')->onDelete('cascade');
            $table->string('custom_id'); // El ID único que enviamos en el lote
            $table->string('original_data')->nullable(); // Datos originales (opcional)
            $table->text('analysis_result'); // La respuesta de Claude
            $table->string('status')->default('pending'); // succeeded, errored
            $table->string('error_message')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('gps_analyses');
        Schema::dropIfExists('gps_batches');
    }
};
