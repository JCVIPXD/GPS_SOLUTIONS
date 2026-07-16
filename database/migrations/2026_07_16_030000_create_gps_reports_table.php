<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Rastrea la generacion asincrona de reportes exportables (FASE 2.3,
     * `App\Jobs\GenerateGpsReport`): permite que `GpsReportController`
     * liste solicitudes y sirva la descarga una vez que el job termine.
     */
    public function up(): void
    {
        Schema::create('gps_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();
            $table->foreignUuid('gps_analysis_id')->constrained('gps_analyses')->cascadeOnDelete();

            // Nullable + nullOnDelete: si el usuario que lo solicito se
            // elimina definitivamente, el reporte y su archivo se conservan.
            $table->foreignId('requested_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('format', 10); // pdf, csv, excel
            $table->string('status', 20)->default('queued'); // queued, processing, completed, failed
            $table->string('file_path')->nullable();
            $table->text('error_message')->nullable();

            $table->timestamps();

            $table->index(['empresa_id', 'status', 'created_at']);
            $table->index('gps_analysis_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_reports');
    }
};
