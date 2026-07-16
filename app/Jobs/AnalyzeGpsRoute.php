<?php

namespace App\Jobs;

use App\Events\GpsBatchAnalyzed;
use App\Models\GpsBatch;
use App\Services\GpsAlertService;
use App\Services\GpsAnalysisService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Procesa un {@see GpsBatch} pendiente: calcula distancia/velocidad/paradas
 * con {@see GpsAnalysisService}, genera alertas por anomalías con
 * {@see GpsAlertService} y deja el lote en `completed` o `failed`.
 */
class AnalyzeGpsRoute implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 300;

    public function __construct(public GpsBatch $batch) {}

    public function handle(GpsAnalysisService $analysisService, GpsAlertService $alertService): void
    {
        // Se cargan los puntos una sola vez aquí y se reutilizan vía
        // GpsAnalysisService::analyzeBatchWithPoints() para evitar una
        // segunda consulta y transacciones anidadas (ver FASE 2.2 / C2).
        $points = $this->batch->points()->orderBy('timestamp')->get();

        if ($points->count() < 2) {
            $this->batch->update([
                'status' => 'completed',
                'processed_points' => $points->count(),
            ]);

            Log::info("AnalyzeGpsRoute: batch {$this->batch->id} tiene menos de 2 puntos, no se generó análisis.");

            return;
        }

        DB::transaction(function () use ($points, $analysisService, $alertService) {
            $this->batch->update(['status' => 'processing']);

            try {
                $analysis = $analysisService->analyzeBatchWithPoints($this->batch, $points);

                $alertService->checkAnomalies($analysis);

                $this->batch->update([
                    'status' => 'completed',
                    'processed_points' => $points->count(),
                    'results_summary' => [
                        'distance_km' => (float) $analysis->distance_km,
                        'duration_seconds' => $analysis->duration_seconds,
                        'avg_speed_kmh' => (float) $analysis->avg_speed_kmh,
                        'max_speed_kmh' => (float) $analysis->max_speed_kmh,
                        'stops_count' => $analysis->stops_count,
                    ],
                ]);

                event(new GpsBatchAnalyzed($this->batch, $analysis));
            } catch (Throwable $e) {
                $this->batch->update([
                    'status' => 'failed',
                    'error_message' => $e->getMessage(),
                ]);

                Log::error("AnalyzeGpsRoute: batch {$this->batch->id} falló: {$e->getMessage()}");

                throw $e;
            }
        });
    }
}
