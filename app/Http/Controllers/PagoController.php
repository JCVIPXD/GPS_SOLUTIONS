<?php

namespace App\Http\Controllers;

use App\Models\GpsInstallation;
use App\Models\Pago;
use App\Models\Renovacion;
use App\Models\Vehiculo;
use App\Services\Auditoria\AuditLogger;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PagoController extends Controller
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function index(Request $request): Response
    {
        return Inertia::render('Pagos/Index', ['pagos' => Pago::query()->where('empresa_id', $this->empresaId($request))->with(['vehiculo:id,placa', 'cliente:id,razon_social'])->latest('fecha_pago')->get()->map(fn (Pago $p) => $this->paymentData($p))->all()]);
    }

    public function create(Request $request, ?int $vehiculoId = null): Response
    {
        $vehicles = Vehiculo::query()->byEmpresa($this->empresaId($request))->with(['cliente:id,razon_social', 'activeGpsInstallation'])->orderBy('placa')->get()->filter(fn (Vehiculo $v) => $v->activeGpsInstallation !== null)->map(fn (Vehiculo $v) => $this->vehicleData($v))->values()->all();

        return Inertia::render('Pagos/Form', ['vehiculos' => $vehicles, 'selectedVehiculoId' => $vehiculoId]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'vehiculoId' => ['required', 'integer'], 'tipo' => ['required', Rule::in(['renovacion', 'instalacion'])], 'fechaPago' => ['required', 'date'], 'monto' => ['required', 'numeric', 'min:0.01'], 'mesCobertura' => ['nullable', 'date_format:Y-m'], 'banco' => ['required', 'string', 'max:80'], 'metodo' => ['required', 'string', 'max:80'], 'numeroOperacion' => ['nullable', 'string', 'max:120'], 'observacion' => ['nullable', 'string', 'max:500'],
        ]);
        $empresaId = $this->empresaId($request);
        $vehicle = Vehiculo::query()->byEmpresa($empresaId)->findOrFail($data['vehiculoId']);

        DB::transaction(function () use ($data, $empresaId, $vehicle, $request): void {
            $installation = GpsInstallation::query()->byEmpresa($empresaId)->active()->where('vehiculo_id', $vehicle->id)->lockForUpdate()->firstOrFail();
            $payment = Pago::create(['empresa_id' => $empresaId, 'vehiculo_id' => $vehicle->id, 'cliente_id' => $vehicle->cliente_id, 'tipo_pago' => $data['tipo'], 'monto' => $data['monto'], 'banco' => $data['banco'], 'metodo_pago' => $data['metodo'], 'numero_operacion' => $data['numeroOperacion'] ?: null, 'mes_cobertura' => $data['mesCobertura'] ? $data['mesCobertura'].'-01' : null, 'observacion' => $data['observacion'] ?: null, 'fecha_pago' => $data['fechaPago'], 'estado_registro' => 'registrado', 'user_id' => $request->user()->id]);
            $this->auditLogger->log('pago_registrado', ['tabla' => 'pagos', 'registro_id' => $payment->id, 'empresa_id' => $empresaId, 'observacion' => "{$data['tipo']} · {$data['monto']}"]);
            if ($data['tipo'] !== 'renovacion') {
                return;
            }
            $previous = $installation->fecha_vencimiento;
            $months = max(1, (int) ($installation->periodo_meses ?? 1));
            $coverageEnd = $data['mesCobertura']
                ? CarbonImmutable::createFromFormat('Y-m', $data['mesCobertura'])->endOfMonth()
                : null;
            $base = CarbonImmutable::parse($previous)->isFuture() ? CarbonImmutable::parse($previous) : CarbonImmutable::parse($data['fechaPago'])->subDay();
            $next = $coverageEnd && $coverageEnd->greaterThan($base)
                ? $coverageEnd
                : $base->addMonthsNoOverflow($months);
            $installation->update(['fecha_vencimiento' => $next]);
            $vehicle->update(['estado_servicio' => 'activo']);
            Renovacion::create(['empresa_id' => $empresaId, 'vehiculo_id' => $vehicle->id, 'pago_id' => $payment->id, 'fecha_anterior' => $previous, 'fecha_nueva' => $next, 'periodo_meses' => $months, 'monto_base' => $installation->precio_renovacion, 'monto_final' => $data['monto'], 'observacion' => $data['observacion'] ?: null, 'user_id' => $request->user()->id, 'ip_registro' => $request->ip()]);
        });

        return redirect()->route('vehiculos.expediente', ['id' => $vehicle->id])->with('success', 'Pago registrado y vigencia renovada.');
    }

    public function renewals(Request $request): Response
    {
        $today = CarbonImmutable::today();
        $renewals = GpsInstallation::query()
            ->byEmpresa($this->empresaId($request))
            ->active()
            ->with('vehiculo.cliente')
            ->orderBy('fecha_vencimiento')
            ->get()
            ->map(function (GpsInstallation $installation) use ($today): array {
                $days = $today->diffInDays($installation->fecha_vencimiento, false);

                return [
                    'id' => $installation->id,
                    'placa' => $installation->vehiculo->placa,
                    'cliente' => $installation->vehiculo->cliente?->razon_social,
                    'plan' => ucfirst($installation->tipo_vigencia),
                    'fechaVencimiento' => $installation->fecha_vencimiento->toDateString(),
                    'dias' => $days,
                    'monto' => (float) $installation->precio_renovacion,
                    'videovigilancia' => false,
                    'semaforo' => match (true) {
                        $days <= 0 => ['label' => 'Vencido', 'tone' => 'rose'],
                        $days <= 7 => ['label' => '7 días', 'tone' => 'orange'],
                        $days <= 15 => ['label' => '15 días', 'tone' => 'amber'],
                        default => ['label' => 'Vigente', 'tone' => 'emerald'],
                    },
                ];
            })
            ->all();

        return Inertia::render('Renovaciones/Index', ['renovaciones' => $renewals]);
    }

    private function vehicleData(Vehiculo $v): array
    {
        $i = $v->activeGpsInstallation;

        return ['id' => $v->id, 'placa' => $v->placa, 'marca' => $v->marca, 'modelo' => $v->modelo, 'cliente' => ['razonSocial' => $v->cliente?->razon_social], 'precioRenovacion' => (float) $i->precio_renovacion, 'descuento' => (float) $i->descuento, 'costoVideoMensual' => 0];
    }

    private function paymentData(Pago $p): array
    {
        return ['id' => $p->id, 'fechaPago' => $p->fecha_pago->toDateString(), 'vehiculoPlaca' => $p->vehiculo->placa, 'cliente' => $p->cliente->razon_social, 'tipo' => $p->tipo_pago, 'monto' => (float) $p->monto, 'metodo' => $p->metodo_pago, 'banco' => $p->banco, 'mesCobertura' => $p->mes_cobertura?->format('Y-m')];
    }

    private function empresaId(Request $r): int
    {
        return (int) $r->user()->empresa_id;
    }
}
