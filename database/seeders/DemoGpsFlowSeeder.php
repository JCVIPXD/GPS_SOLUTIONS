<?php

namespace Database\Seeders;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Models\Vehiculo;
use App\Services\GpsInstallationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoGpsFlowSeeder extends Seeder
{
    private const EMPRESA_RUC = '20609999991';

    private const CLIENTE_DOCUMENTO = '20609999992';

    private const VEHICULO_PLACA = 'DEM-001';

    private const DEVICE_IMEI = 'DEMO-GPS-0001';

    public function run(): void
    {
        DB::transaction(function (): void {
            $empresa = Empresa::firstOrCreate(
                ['ruc' => self::EMPRESA_RUC],
                [
                    'razon_social' => 'GPS SOLUTIONS S.A.C.',
                    'nombre_comercial' => 'GPS Solutions ERP',
                    'telefono' => '+51 900 000 000',
                    'correo' => 'operaciones@gpssolutions.pe',
                    'direccion' => 'Lima, Peru',
                    'estado' => 'activo',
                ],
            );

            $cliente = Cliente::query()->firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'numero_documento' => self::CLIENTE_DOCUMENTO,
                ],
                [
                    'tipo_documento' => 'RUC',
                    'razon_social' => 'Cliente Demo GPS',
                    'nombre_comercial' => 'Demo GPS',
                    'estado' => 'activo',
                ],
            );

            $vehiculo = Vehiculo::query()->firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'placa' => self::VEHICULO_PLACA,
                ],
                [
                    'cliente_id' => $cliente->id,
                    'marca' => 'Toyota',
                    'modelo' => 'Hilux',
                    'estado_servicio' => 'activo',
                ],
            );

            $device = GpsDevice::query()->firstOrCreate(
                [
                    'empresa_id' => $empresa->id,
                    'imei' => self::DEVICE_IMEI,
                ],
                [
                    'device_type' => 'simulator',
                    'status' => 'active',
                ],
            );

            $this->installDemoDeviceIfAvailable($empresa, $device, $vehiculo);

            $session = GpsSession::query()
                ->byEmpresa($empresa->id)
                ->active()
                ->where('device_id', $device->id)
                ->first();

            if ($session === null) {
                $session = GpsSession::create([
                    'empresa_id' => $empresa->id,
                    'vehicle_id' => (string) $vehiculo->id,
                    'device_id' => $device->id,
                    'started_at' => now()->subMinutes(5),
                    'status' => 'active',
                    'total_points' => 1,
                ]);
            }

            $hasPoint = GpsPoint::query()
                ->where('empresa_id', $empresa->id)
                ->where('session_id', $session->id)
                ->where('device_id', $device->id)
                ->exists();

            if (! $hasPoint) {
                GpsPoint::create([
                    'empresa_id' => $empresa->id,
                    'session_id' => $session->id,
                    'device_id' => $device->id,
                    'latitude' => -12.0464,
                    'longitude' => -77.0428,
                    'speed' => 36.5,
                    'accuracy' => 8,
                    'heading' => 90,
                    'timestamp' => now()->subMinute(),
                ]);
            }
        });
    }

    private function installDemoDeviceIfAvailable(Empresa $empresa, GpsDevice $device, Vehiculo $vehiculo): void
    {
        $activeInstallation = GpsInstallation::query()
            ->byEmpresa($empresa->id)
            ->active()
            ->where(function (Builder $query) use ($device, $vehiculo): void {
                $query->where('gps_device_id', $device->id)
                    ->orWhere('vehiculo_id', $vehiculo->id);
            })
            ->first();

        if ($activeInstallation !== null) {
            return;
        }

        app(GpsInstallationService::class)->install($device, $vehiculo, [
            'sim' => '894302100000000001',
            'operador' => 'CLARO',
            'tecnologia' => '4G',
            'fecha_instalacion' => now()->toDateString(),
            'tipo_vigencia' => 'anual',
            'periodo_meses' => 12,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
        ]);
    }
}
