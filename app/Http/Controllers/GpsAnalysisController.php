<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\AuthorizesGpsCompanyScope;
use App\Http\Resources\Gps\GpsAnalysisResource;
use App\Http\Resources\Gps\GpsPointResource;
use App\Models\GpsBatch;
use App\Models\GpsSession;

/**
 * Consultas de posicion actual y analisis de rutas GPS, FASE 2.3.
 */
class GpsAnalysisController extends Controller
{
    use AuthorizesGpsCompanyScope;

    public function getCurrentPosition(GpsSession $session): GpsPointResource
    {
        $this->ensureSameEmpresa($session->empresa_id);

        $point = $session->points()->latest('timestamp')->first();

        abort_if($point === null, 404, 'La sesion aun no tiene puntos GPS registrados.');

        return new GpsPointResource($point);
    }

    public function getAnalysis(GpsBatch $batch): GpsAnalysisResource
    {
        $this->ensureSameEmpresa($batch->empresa_id);

        $analysis = $batch->analysis()->with('alerts')->first();

        abort_if($analysis === null, 404, 'El lote aun no tiene un analisis generado.');

        return new GpsAnalysisResource($analysis);
    }
}
