<?php

namespace App\Http\Controllers;

use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Vehiculo;
use App\Services\Auditoria\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TechnicalSupportController extends Controller
{
    public function __construct(private readonly AuditLogger $audit) {}

    public function storeIncident(Request $request, int $vehiculo): RedirectResponse
    {
        $data = $request->validate(['tipo' => ['required', 'string', 'max:80'], 'descripcion' => ['required', 'string', 'max:2000'], 'tecnico' => ['nullable', 'string', 'max:120'], 'fecha_reporte' => ['nullable', 'date']]);
        $vehicle = $this->vehicle($request, $vehiculo);
        $incident = Incidencia::create([...$data, 'empresa_id' => $vehicle->empresa_id, 'vehiculo_id' => $vehicle->id, 'fecha_reporte' => $data['fecha_reporte'] ?? today(), 'user_id' => $request->user()->id]);
        $this->audit->log('incidencia_registrada', ['tabla' => 'incidencias', 'registro_id' => $incident->id, 'empresa_id' => $vehicle->empresa_id, 'observacion' => $data['tipo']]);

        return back()->with('success', 'Incidencia registrada.');
    }

    public function storeMaintenance(Request $request, int $vehiculo): RedirectResponse
    {
        $data = $request->validate(['tipo' => ['required', 'string', 'max:80'], 'descripcion' => ['required', 'string', 'max:2000'], 'fecha_programada' => ['required', 'date'], 'tecnico' => ['nullable', 'string', 'max:120']]);
        $vehicle = $this->vehicle($request, $vehiculo);
        $maintenance = Mantenimiento::create([...$data, 'empresa_id' => $vehicle->empresa_id, 'vehiculo_id' => $vehicle->id, 'user_id' => $request->user()->id]);
        $this->audit->log('mantenimiento_programado', ['tabla' => 'mantenimientos', 'registro_id' => $maintenance->id, 'empresa_id' => $vehicle->empresa_id, 'observacion' => $data['tipo']]);

        return back()->with('success', 'Mantenimiento programado.');
    }

    public function closeIncident(Request $request, int $incidencia): RedirectResponse
    {
        $data = $request->validate(['solucion' => ['required', 'string', 'max:2000']]);
        $item = Incidencia::where('empresa_id', (int) $request->user()->empresa_id)->findOrFail($incidencia);
        $item->update(['estado' => 'resuelta', 'solucion' => $data['solucion'], 'fecha_solucion' => today()]);

        return back()->with('success', 'Incidencia cerrada.');
    }

    public function closeMaintenance(Request $request, int $mantenimiento): RedirectResponse
    {
        $data = $request->validate(['resultado' => ['required', 'string', 'max:2000']]);
        $item = Mantenimiento::where('empresa_id', (int) $request->user()->empresa_id)->findOrFail($mantenimiento);
        $item->update(['estado' => 'realizado', 'resultado' => $data['resultado'], 'fecha_realizada' => today()]);

        return back()->with('success', 'Mantenimiento cerrado.');
    }

    private function vehicle(Request $r, int $id): Vehiculo
    {
        return Vehiculo::query()->byEmpresa((int) $r->user()->empresa_id)->findOrFail($id);
    }
}
