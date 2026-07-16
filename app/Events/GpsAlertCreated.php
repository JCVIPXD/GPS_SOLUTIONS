<?php

namespace App\Events;

use App\Models\GpsAlert;
use App\Services\GpsAlertService;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Emitido cada vez que {@see GpsAlertService::createAlert()}
 * registra una alerta nueva.
 *
 * Nota (FASE 2.1): sin `ShouldBroadcast` todavía; ver {@see GpsPointReceived}.
 */
class GpsAlertCreated
{
    use Dispatchable;

    public function __construct(public GpsAlert $alert) {}
}
