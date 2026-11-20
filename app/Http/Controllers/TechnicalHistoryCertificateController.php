<?php

namespace App\Http\Controllers;

use App\Models\GpsInstallation;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Vehiculo;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class TechnicalHistoryCertificateController extends Controller
{
    public function download(Request $request, int $vehiculo)
    {
        $vehicle = Vehiculo::query()->byEmpresa((int) $request->user()->empresa_id)->with('cliente')->findOrFail($vehiculo);
        $events = collect();
        GpsInstallation::query()->byEmpresa($vehicle->empresa_id)->where('vehiculo_id', $vehicle->id)->get()->each(fn ($item) => $events->push(['fecha' => $item->created_at, 'tipo' => 'INSTALACIÓN GPS', 'tecnico' => 'Sistema', 'descripcion' => "IMEI: {$item->imei} · {$item->status}"]));
        Incidencia::where('vehiculo_id', $vehicle->id)->get()->each(fn ($item) => $events->push(['fecha' => $item->fecha_reporte, 'tipo' => 'INCIDENCIA', 'tecnico' => $item->tecnico, 'descripcion' => $item->descripcion]));
        Mantenimiento::where('vehiculo_id', $vehicle->id)->get()->each(fn ($item) => $events->push(['fecha' => $item->fecha_programada, 'tipo' => 'MANTENIMIENTO', 'tecnico' => $item->tecnico, 'descripcion' => $item->descripcion]));

        return Pdf::loadView('documents.technical-history-certificate', ['vehicle' => $vehicle, 'events' => $events->sortByDesc('fecha')])->setPaper('a4')->download("constancia-historial-{$vehicle->placa}.pdf");
    }
}
