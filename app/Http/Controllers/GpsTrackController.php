<?php

namespace App\Http\Controllers;

use App\Exceptions\DeviceNotFoundException;
use App\Http\Controllers\Concerns\AuthorizesGpsCompanyScope;
use App\Http\Requests\Gps\StoreGpsPointRequest;
use App\Http\Resources\Gps\GpsPointResource;
use App\Models\GpsDevice;
use App\Services\GpsDataService;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

/**
 * Ingesta de puntos GPS (`POST /api/gps/track`), FASE 2.3.
 */
class GpsTrackController extends Controller
{
    use AuthorizesGpsCompanyScope;

    public function store(StoreGpsPointRequest $request, GpsDataService $gpsDataService): JsonResponse
    {
        $validated = $request->validated();

        // La existencia de `device_id` ya la valida StoreGpsPointRequest;
        // aqui solo falta confirmar que pertenece a la empresa del usuario.
        $device = GpsDevice::findOrFail($validated['device_id']);

        $this->ensureSameEmpresa($device->empresa_id);

        try {
            $point = $gpsDataService->ingestPoint($validated);
        } catch (DeviceNotFoundException $e) {
            abort(404, $e->getMessage());
        } catch (InvalidArgumentException $e) {
            abort(422, $e->getMessage());
        }

        if ($point === null) {
            return response()->json([
                'message' => 'Punto GPS duplicado: descartado por la ventana de deduplicacion.',
            ]);
        }

        return (new GpsPointResource($point))
            ->response()
            ->setStatusCode(201);
    }
}
