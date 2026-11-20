<?php

namespace App\Http\Controllers;

use App\Models\Vehiculo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class GpsServiceCertificateController extends Controller
{
    public function download(Request $request, int $vehiculo)
    {
        $vehicle = Vehiculo::query()->byEmpresa((int) $request->user()->empresa_id)
            ->with(['cliente', 'activeGpsInstallation.device'])
            ->findOrFail($vehiculo);
        $installation = $vehicle->activeGpsInstallation;
        abort_if($installation === null, 422, 'La unidad no tiene una instalación GPS activa.');

        return Pdf::loadView('documents.gps-service-certificate', compact('vehicle', 'installation'))
            ->setPaper('a4')
            ->download("constancia-servicio-gps-{$vehicle->placa}.pdf");
    }
}
