<?php

namespace App\Http\Controllers;

use App\Http\Resources\Gps\GpsDeviceCollection;
use App\Models\GpsDevice;
use Illuminate\Http\Request;

/**
 * Listado de dispositivos GPS de la empresa autenticada, FASE 2.4.
 *
 * Punto de partida para la pantalla de monitoreo en tiempo real: expone,
 * por cada dispositivo, su sesion activa mas reciente (si existe) y el
 * ultimo punto GPS conocido de esa sesion, para poder pintar el mapa sin
 * una segunda peticion por dispositivo.
 */
class GpsDeviceController extends Controller
{
    public function index(Request $request): GpsDeviceCollection
    {
        $devices = GpsDevice::query()
            ->forMonitoring($request->user()->empresa_id)
            ->get();

        return new GpsDeviceCollection($devices);
    }
}
