<?php

namespace App\Jobs;

use App\Models\GpsAnalysis;
use App\Models\GpsReport;
use App\Models\User;
use App\Services\GpsExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use Throwable;

/**
 * Genera a demanda un reporte exportable (PDF/CSV/Excel) de un
 * {@see GpsAnalysis}, usando {@see GpsExportService}.
 *
 * Uso típico (desde un controller, FASE 2.3):
 * `GenerateGpsReport::dispatch($analysis, auth()->user(), 'csv');`
 *
 * Si se pasa un {@see GpsReport} (ver `GpsReportController::store()`), su
 * `status`/`file_path`/`error_message` se actualizan a medida que avanza el
 * job, para que `GpsReportController::index()`/`download()` puedan
 * consultar el resultado sin bloquearse esperando a que termine.
 */
class GenerateGpsReport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;

    public int $timeout = 600;

    private const SUPPORTED_FORMATS = ['pdf', 'csv', 'excel'];

    public function __construct(
        public GpsAnalysis $analysis,
        public User $requestedBy,
        public string $format = 'csv',
        public ?GpsReport $report = null,
    ) {}

    public function handle(GpsExportService $exportService): void
    {
        if (! in_array($this->format, self::SUPPORTED_FORMATS, true)) {
            $message = "Formato de reporte no soportado: [{$this->format}].";

            $this->report?->update(['status' => 'failed', 'error_message' => $message]);

            throw new InvalidArgumentException($message);
        }

        $this->report?->update(['status' => 'processing']);

        try {
            $path = match ($this->format) {
                'pdf' => $exportService->toPDF($this->analysis),
                'csv' => $exportService->toCSV($this->analysis),
                'excel' => $exportService->toExcel($this->analysis),
            };

            $this->report?->update(['status' => 'completed', 'file_path' => $path]);

            Log::info("GenerateGpsReport: reporte {$this->format} generado para analysis {$this->analysis->id}.", [
                'path' => $path,
                'requested_by' => $this->requestedBy->id,
            ]);

            // Notificación al usuario reservada para cuando exista la
            // clase de notificación correspondiente (ver ARCHITECTURE_GPS_DETAILED.md).
            // $this->requestedBy->notify(new GpsReportReady($path));
        } catch (Throwable $e) {
            $this->report?->update(['status' => 'failed', 'error_message' => $e->getMessage()]);

            Log::error("GenerateGpsReport: falló la generación del reporte {$this->format} para analysis {$this->analysis->id}: {$e->getMessage()}");

            throw $e;
        }
    }
}
