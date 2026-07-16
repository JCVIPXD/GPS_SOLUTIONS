<?php

namespace App\Jobs;

use App\Models\GpsBatch;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Agrupa periódicamente los puntos GPS sin procesar (`batch_id IS NULL`) en
 * lotes ({@see GpsBatch}) de hasta `gps.batch_size_points` puntos por sesión,
 * y dispara {@see AnalyzeGpsRoute} para cada lote creado.
 *
 * Pensado para ejecutarse cada 5 minutos vía el scheduler (ver
 * `routes/console.php`), aunque también puede despacharse manualmente
 * (p. ej. desde tinker o tests con `ProcessGpsPoints::dispatchSync()`).
 *
 * Nota (FASE 2.2 / M1): el scheduler registra este job con
 * `everyFiveMinutes()->withoutOverlapping()` para evitar una race condition
 * en la que dos ejecuciones concurrentes (p. ej. si un run anterior tarda
 * más de 5 minutos o se reintenta) lean los mismos puntos `unprocessed` y
 * generen batches duplicados con los mismos puntos.
 */
class ProcessGpsPoints implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    public function handle(): void
    {
        $batchSize = (int) config('gps.batch_size_points', 1000);

        $sessionIds = GpsPoint::query()
            ->unprocessed()
            ->distinct()
            ->pluck('session_id');

        $totalBatches = 0;
        $totalPoints = 0;

        foreach ($sessionIds as $sessionId) {
            $session = GpsSession::find($sessionId);

            if (! $session) {
                continue;
            }

            [$batchesCreated, $pointsGrouped] = $this->groupSessionPoints($session, $batchSize);

            $totalBatches += $batchesCreated;
            $totalPoints += $pointsGrouped;
        }

        Log::info("ProcessGpsPoints: {$totalBatches} batches creados con {$totalPoints} puntos totales.");
    }

    /**
     * Agrupa en lotes de hasta `$batchSize` los puntos sin procesar de una
     * sesión, creando un {@see GpsBatch} por cada lote y disparando su
     * análisis.
     *
     * @return array{0: int, 1: int} [batches creados, puntos agrupados]
     */
    private function groupSessionPoints(GpsSession $session, int $batchSize): array
    {
        $batchesCreated = 0;
        $pointsGrouped = 0;

        GpsPoint::query()
            ->where('session_id', $session->id)
            ->unprocessed()
            ->orderBy('timestamp')
            ->pluck('id')
            ->chunk($batchSize)
            ->each(function ($pointIds) use ($session, &$batchesCreated, &$pointsGrouped) {
                $batch = GpsBatch::create([
                    'empresa_id' => $session->empresa_id,
                    'session_id' => $session->id,
                    'total_points' => $pointIds->count(),
                    'status' => 'pending',
                ]);

                GpsPoint::query()
                    ->whereIn('id', $pointIds)
                    ->update(['batch_id' => $batch->id]);

                AnalyzeGpsRoute::dispatch($batch);

                $batchesCreated++;
                $pointsGrouped += $pointIds->count();
            });

        return [$batchesCreated, $pointsGrouped];
    }
}
