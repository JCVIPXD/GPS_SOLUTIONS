<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVehiculoRequest;
use App\Http\Requests\UpdateVehiculoRequest;
use App\Models\Cliente;
use App\Models\Incidencia;
use App\Models\Mantenimiento;
use App\Models\Pago;
use App\Models\Renovacion;
use App\Models\Vehiculo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VehiculoController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('Vehiculos/Index', [
            'vehiculos' => Vehiculo::query()
                ->byEmpresa($this->empresaId($request))
                ->with(['cliente:id,tipo_documento,numero_documento,razon_social', 'activeGpsInstallation.device:id,imei'])
                ->orderBy('placa')
                ->get()
                ->map(fn (Vehiculo $vehiculo): array => $this->vehicleData($vehiculo))
                ->all(),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Vehiculos/Form', [
            'mode' => 'create',
            'vehiculo' => null,
            'clientes' => $this->clientesForForm($request),
        ]);
    }

    public function store(StoreVehiculoRequest $request): RedirectResponse
    {
        $vehiculo = Vehiculo::create([
            ...$request->validated(),
            'empresa_id' => $this->empresaId($request),
        ]);

        return redirect()
            ->route('vehiculos.expediente', ['id' => $vehiculo->id])
            ->with('success', 'Vehículo registrado. El siguiente paso es preparar su instalación GPS.');
    }

    public function show(Request $request, int $id): Response
    {
        $vehicle = $this->vehicleForEmpresa($request, $id);
        $vehicle->load([
            'cliente:id,tipo_documento,numero_documento,razon_social,telefono,correo',
            'activeGpsInstallation.device:id,imei,device_type,status,battery_level,last_ping_at',
            'pagos:id,vehiculo_id,tipo_pago,monto,metodo_pago,fecha_pago',
            'renovaciones:id,vehiculo_id,fecha_anterior,fecha_nueva,periodo_meses,monto_final',
        ]);

        return Inertia::render('Vehiculos/Expediente', [
            'vehiculo' => $this->vehicleData($vehicle, true),
        ]);
    }

    public function edit(Request $request, int $id): Response
    {
        $vehicle = $this->vehicleForEmpresa($request, $id);

        return Inertia::render('Vehiculos/Form', [
            'mode' => 'edit',
            'vehiculo' => $this->vehicleData($vehicle),
            'clientes' => $this->clientesForForm($request, $vehicle->cliente_id),
        ]);
    }

    public function update(UpdateVehiculoRequest $request, int $id): RedirectResponse
    {
        $vehicle = $this->vehicleForEmpresa($request, $id);
        $vehicle->update($request->validated());

        return redirect()
            ->route('vehiculos.expediente', ['id' => $vehicle->id])
            ->with('success', 'Vehículo actualizado correctamente.');
    }

    /** @return array<int, array{id: int, razon_social: string, numero_documento: string}> */
    private function clientesForForm(Request $request, ?int $selectedClienteId = null): array
    {
        return Cliente::query()
            ->byEmpresa($this->empresaId($request))
            ->where(function ($query) use ($selectedClienteId): void {
                $query->where('estado', '!=', 'inactivo')
                    ->when($selectedClienteId !== null, fn ($query) => $query->orWhereKey($selectedClienteId));
            })
            ->orderBy('razon_social')
            ->get(['id', 'razon_social', 'numero_documento'])
            ->map(fn (Cliente $cliente): array => [
                'id' => $cliente->id,
                'razon_social' => $cliente->razon_social,
                'numero_documento' => $cliente->numero_documento,
            ])
            ->all();
    }

    private function vehicleForEmpresa(Request $request, int $vehicleId): Vehiculo
    {
        return Vehiculo::query()
            ->byEmpresa($this->empresaId($request))
            ->findOrFail($vehicleId);
    }

    /** @return array<string, mixed> */
    private function vehicleData(Vehiculo $vehicle, bool $includeDetails = false): array
    {
        $installation = $vehicle->activeGpsInstallation;

        return [
            'id' => $vehicle->id,
            'cliente_id' => $vehicle->cliente_id,
            'placa' => $vehicle->placa,
            'marca' => $vehicle->marca,
            'modelo' => $vehicle->modelo,
            'anio' => $vehicle->anio,
            'color' => $vehicle->color,
            'vin' => $vehicle->vin,
            'motor' => $vehicle->motor,
            'estado_servicio' => $vehicle->estado_servicio,
            'tiene_videovigilancia' => $vehicle->tiene_videovigilancia,
            'cliente' => $vehicle->cliente === null ? null : [
                'razon_social' => $vehicle->cliente->razon_social,
                'numero_documento' => $vehicle->cliente->numero_documento,
                'tipo_documento' => $vehicle->cliente->tipo_documento,
                'telefono' => $vehicle->cliente->telefono,
                'correo' => $vehicle->cliente->correo,
            ],
            'instalacion_gps' => $installation === null ? null : [
                'id' => $installation->id,
                'imei' => $installation->device?->imei ?? $installation->imei,
                'sim' => $installation->sim,
                'operador' => $installation->operador,
                'tecnologia' => $installation->tecnologia,
                'fecha_instalacion' => $installation->fecha_instalacion?->toDateString(),
                'fecha_vencimiento' => $installation->fecha_vencimiento?->toDateString(),
                'status' => $installation->status,
            ],
            ...($includeDetails ? [
                'pagos' => $vehicle->pagos->sortByDesc('fecha_pago')->map(fn (Pago $p) => ['id' => $p->id, 'tipo' => $p->tipo_pago, 'monto' => (float) $p->monto, 'metodo' => $p->metodo_pago, 'fecha' => $p->fecha_pago->toDateString()])->values()->all(),
                'renovaciones' => $vehicle->renovaciones->sortByDesc('fecha_nueva')->map(fn (Renovacion $r) => ['id' => $r->id, 'fecha_anterior' => $r->fecha_anterior->toDateString(), 'fecha_nueva' => $r->fecha_nueva->toDateString(), 'periodo_meses' => $r->periodo_meses, 'monto' => (float) $r->monto_final])->values()->all(),
                'incidencias' => Incidencia::query()->where('vehiculo_id', $vehicle->id)->orderByDesc('fecha_reporte')->get()->map(fn (Incidencia $i) => ['id' => $i->id, 'tipo' => $i->tipo, 'descripcion' => $i->descripcion, 'estado' => $i->estado, 'tecnico' => $i->tecnico, 'fecha' => $i->fecha_reporte->toDateString()])->all(),
                'mantenimientos' => Mantenimiento::query()->where('vehiculo_id', $vehicle->id)->orderByDesc('fecha_programada')->get()->map(fn (Mantenimiento $m) => ['id' => $m->id, 'tipo' => $m->tipo, 'descripcion' => $m->descripcion, 'estado' => $m->estado, 'tecnico' => $m->tecnico, 'fecha' => $m->fecha_programada->toDateString()])->all(),
            ] : []),
        ];
    }

    private function empresaId(Request $request): int
    {
        return (int) $request->user()->empresa_id;
    }
}
