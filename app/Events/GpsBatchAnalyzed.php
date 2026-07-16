<?php

namespace App\Events;

use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Services\GpsAnalysisService;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Emitido cuando {@see GpsAnalysisService::analyzeBatch()}
 * termina de procesar un lote.
 *
 * Nota (FASE 2.1): sin `ShouldBroadcast` todavía; ver {@see GpsPointReceived}.
 */
class GpsBatchAnalyzed
{
    use Dispatchable;

    public function __construct(public GpsBatch $batch, public GpsAnalysis $analysis) {}
}
