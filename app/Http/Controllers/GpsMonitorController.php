<?php

namespace App\Http\Controllers;

use App\Http\Resources\Gps\GpsDeviceCollection;
use App\Models\GpsDevice;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pagina de Monitoreo GPS (FASE 2.4).
 *
 * Renderiza la pantalla real de seguimiento en tiempo real con la primera
 * carga de dispositivos resuelta desde el servidor (mismo shape que expone
 * `GET /api/gps/devices`), para que el mapa no dependa de un fetch inicial
 * adicional. El refresco periodico en el cliente si consume esa API JSON.
 */
class GpsMonitorController extends Controller
{
    public function index(Request $request): Response
    {
        $devices = GpsDevice::query()
            ->forMonitoring($request->user()->empresa_id)
            ->get();

        // Se resuelve via `response()` (en vez de `toArray()`) para forzar la
        // misma serializacion completa que usa `GET /api/gps/devices`: los
        // recursos anidados (p. ej. `last_point`) quedan totalmente resueltos
        // a arrays planos. Si se pasara el resultado de `toArray()` tal cual,
        // esos recursos anidados llegarian sin resolver a Inertia, que los
        // detecta como `Responsable` y los envuelve de nuevo en `data`,
        // duplicando el wrap y rompiendo el shape esperado por el frontend.
        $payload = (new GpsDeviceCollection($devices))->response($request)->getData(true);

        return Inertia::render('Gps/Monitor', [
            'devices' => $payload['data'],
        ]);
    }
}
