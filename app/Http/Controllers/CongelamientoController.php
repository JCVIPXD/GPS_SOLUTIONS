<?php

namespace App\Http\Controllers;

use App\Models\Congelamiento;
use App\Models\GpsInstallation;
use App\Models\Vehiculo;
use App\Services\Auditoria\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CongelamientoController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function store(Request $request, int $vehiculo): RedirectResponse
    {
        $data = $request->validate(['motivo' => ['required', 'string', 'max:160'], 'observacion' => ['nullable', 'string', 'max:500']]);
        $vehicle = $this->vehicle($request, $vehiculo);

        DB::transaction(function () use ($request, $data, $vehicle): void {
            abort_if(Congelamiento::where('vehiculo_id', $vehicle->id)->whereNull('fecha_fin')->exists(), 422, 'La unidad ya está congelada.');
            $freeze = Congelamiento::create(['empresa_id' => $vehicle->empresa_id, 'vehiculo_id' => $vehicle->id, 'fecha_inicio' => today(), 'motivo' => $data['motivo'], 'observacion' => $data['observacion'] ?? null, 'user_id' => $request->user()->id]);
            $vehicle->update(['estado_servicio' => 'congelado']);
            $this->auditLogger->log('servicio_congelado', ['tabla' => 'congelamientos', 'registro_id' => $freeze->id, 'empresa_id' => $vehicle->empresa_id, 'observacion' => $data['motivo']]);
        });

        return back()->with('success', 'Servicio congelado correctamente.');
    }

    public function reactivate(Request $request, int $vehiculo): RedirectResponse
    {
        $vehicle = $this->vehicle($request, $vehiculo);
        DB::transaction(function () use ($vehicle): void {
            $freeze = Congelamiento::where('vehiculo_id', $vehicle->id)->whereNull('fecha_fin')->lockForUpdate()->firstOrFail();
            $days = CarbonImmutable::parse($freeze->fecha_inicio)->diffInDays(today());
            $installation = GpsInstallation::query()->byEmpresa($vehicle->empresa_id)->active()->where('vehiculo_id', $vehicle->id)->lockForUpdate()->first();
            if ($installation) {
                $installation->update(['fecha_vencimiento' => $installation->fecha_vencimiento->addDays($days)]);
            }
            $freeze->update(['fecha_fin' => today(), 'dias_congelados' => $days]);
            $vehicle->update(['estado_servicio' => 'activo']);
            $this->auditLogger->log('servicio_reactivado', ['tabla' => 'congelamientos', 'registro_id' => $freeze->id, 'empresa_id' => $vehicle->empresa_id, 'observacion' => "Días congelados: {$days}"]);
        });

        return back()->with('success', 'Servicio reactivado y vigencia ajustada.');
    }

    private function vehicle(Request $request, int $id): Vehiculo
    {
        return Vehiculo::query()->byEmpresa((int) $request->user()->empresa_id)->findOrFail($id);
    }
}
