<?php

namespace App\Http\Controllers;

use App\Models\GpsInstallation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class GpsCommissioningController extends Controller
{
    public function show(Request $request, int $installation): Response
    {
        $installation = GpsInstallation::query()
            ->byEmpresa((int) $request->user()->empresa_id)
            ->with([
                'vehiculo:id,placa,marca,modelo',
                'device:id,imei,device_type,status,battery_level,last_ping_at',
                'device.activeSession.latestPoint',
            ])
            ->findOrFail($installation);
        $vehicle = $installation->vehiculo;

        abort_if($vehicle === null, 404);

        $device = $installation->device;
        $session = $device?->activeSession;
        $point = $session?->latestPoint;

        return Inertia::render('Gps/Commissioning', [
            'installation' => [
                'id' => $installation->id,
                'status' => $installation->status,
                'fecha_instalacion' => $installation->fecha_instalacion?->toDateString(),
                'fecha_vencimiento' => $installation->fecha_vencimiento?->toDateString(),
            ],
            'vehicle' => [
                'id' => $vehicle->id,
                'placa' => $vehicle->placa,
                'marca' => $vehicle->marca,
                'modelo' => $vehicle->modelo,
            ],
            'device' => $device === null ? null : [
                'imei' => $device->imei,
                'device_type' => $device->device_type,
                'status' => $device->status,
                'battery_level' => $device->battery_level,
                'last_ping_at' => $device->last_ping_at?->toIso8601String(),
            ],
            'active_session' => $session === null ? null : [
                'id' => $session->id,
                'status' => $session->status,
                'started_at' => $session->started_at?->toIso8601String(),
            ],
            'last_point' => $point === null ? null : [
                'timestamp' => $point->timestamp?->toIso8601String(),
                'latitude' => (float) $point->latitude,
                'longitude' => (float) $point->longitude,
                'speed' => $point->speed === null ? null : (float) $point->speed,
                'accuracy' => $point->accuracy === null ? null : (float) $point->accuracy,
            ],
        ]);
    }
}
