<?php

namespace App\Jobs;

use App\Models\GpsBatch;
use App\Models\GpsPoint;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Tarea diaria de retención: marca como archivados (`archived_at`) los
 * puntos GPS más antiguos que `gps.retention_days`, y elimina los
 * {@see GpsBatch} fallidos con más de `gps.failed_batch_retention_days`
 * días de antigüedad.
 *
 * Nota: el archivado a S3 (`gps.archive_to_s3`) queda reservado para una
 * integración futura; mientras esa configuración esté deshabilitada, este
 * job solo marca `archived_at` sin subir nada a almacenamiento externo.
 */
class CleanupOldGpsData implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 900;

    private const CHUNK_SIZE = 1000;

    public function handle(): void
    {
        $archivedCount = $this->archiveOldPoints();

        if ($archivedCount === 0) {
            Log::info('CleanupOldGpsData: sin puntos para archivar.');
        } else {
            Log::info("CleanupOldGpsData: {$archivedCount} puntos archivados.");
        }

        $deletedBatches = $this->deleteOldFailedBatches();

        if ($deletedBatches > 0) {
            Log::info("CleanupOldGpsData: {$deletedBatches} lotes fallidos eliminados (antigüedad > ".config('gps.failed_batch_retention_days', 7).' días).');
        }
    }

    private function archiveOldPoints(): int
    {
        $cutoffDate = now()->subDays((int) config('gps.retention_days', 30));

        if ((bool) config('gps.archive_to_s3', false)) {
            Log::warning('CleanupOldGpsData: gps.archive_to_s3 está habilitado pero la integración con S3 todavía no está implementada; solo se marcará archived_at.');
        }

        $archivedCount = 0;

        GpsPoint::withMutationsAllowed(function () use ($cutoffDate, &$archivedCount) {
            GpsPoint::query()
                ->where('created_at', '<', $cutoffDate)
                ->notArchived()
                ->chunkById(self::CHUNK_SIZE, function (Collection $points) use (&$archivedCount) {
                    GpsPoint::query()
                        ->whereIn('id', $points->pluck('id'))
                        ->update(['archived_at' => now()]);

                    $archivedCount += $points->count();
                });
        });

        return $archivedCount;
    }

    private function deleteOldFailedBatches(): int
    {
        $cutoffDate = now()->subDays((int) config('gps.failed_batch_retention_days', 7));

        return GpsBatch::query()
            ->where('status', 'failed')
            ->where('created_at', '<', $cutoffDate)
            ->delete();
    }
}
