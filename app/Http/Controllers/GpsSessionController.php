<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesGpsCompanyScope;
use App\Http\Requests\Gps\CreateGpsSessionRequest;
use App\Http\Requests\Gps\UpdateGpsSessionRequest;
use App\Http\Resources\Gps\GpsSessionResource;
use App\Models\GpsDevice;
use App\Models\GpsSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Gestion de sesiones de rastreo GPS, FASE 2.3.
 */
class GpsSessionController extends Controller
{
    use AuthorizesGpsCompanyScope;

    public function store(CreateGpsSessionRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $device = GpsDevice::findOrFail($validated['device_id']);

        $this->ensureSameEmpresa($device->empresa_id);

        $session = GpsSession::create([
            'empresa_id' => $device->empresa_id,
            'device_id' => $device->id,
            'vehicle_id' => $validated['vehicle_id'],
            'started_at' => now(),
            'status' => 'active',
        ]);

        return (new GpsSessionResource($session))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateGpsSessionRequest $request, GpsSession $session): GpsSessionResource
    {
        $this->ensureSameEmpresa($session->empresa_id);

        $status = $request->validated('status');

        $session->update([
            'status' => $status,
            'ended_at' => $status === 'ended' ? ($session->ended_at ?? now()) : $session->ended_at,
        ]);

        return new GpsSessionResource($session);
    }

    public function destroy(GpsSession $session): Response
    {
        $this->ensureSameEmpresa($session->empresa_id);

        $session->update([
            'status' => 'ended',
            'ended_at' => $session->ended_at ?? now(),
        ]);

        // 204 No Content: sin cuerpo (a diferencia de response()->json(null, 204),
        // que enviaria el string "null" en el body).
        return response('', 204);
    }
}
