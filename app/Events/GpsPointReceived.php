<?php

namespace App\Events;

use App\Models\GpsPoint;
use App\Services\GpsDataService;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Emitido cada vez que {@see GpsDataService} persiste un punto
 * GPS nuevo (no duplicado).
 *
 * Nota (FASE 2.1): esta clase todavía no implementa `ShouldBroadcast`. La
 * transmisión en tiempo real vía WebSocket (Laravel Reverb) se conecta en
 * FASE 2.4; por ahora solo se dispara como evento local.
 */
class GpsPointReceived
{
    use Dispatchable;

    public function __construct(public GpsPoint $point) {}
}
