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

    /**
     * @var array<int, array{documento: string, cliente: string, placa: string, marca: string, modelo: string, imei: string, sim: string, latitude: float, longitude: float}>
     */
    private const FLOWS = [
        [
            'documento' => '20609999992',
            'cliente' => 'Cliente Demo GPS Centro',
            'placa' => 'DEM-001',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'imei' => 'DEMO-GPS-0001',
            'sim' => '894302100000000001',
            'latitude' => -12.0464,
            'longitude' => -77.0428,
        ],
        [
            'documento' => '20609999993',
            'cliente' => 'Cliente Demo GPS Miraflores',
            'placa' => 'DEM-002',
            'marca' => 'Hyundai',
            'modelo' => 'H100',
            'imei' => 'DEMO-GPS-0002',
            'sim' => '894302100000000002',
            'latitude' => -12.0553,
            'longitude' => -77.0451,
        ],
        [
            'documento' => '20609999994',
            'cliente' => 'Cliente Demo GPS Surco',
            'placa' => 'DEM-003',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'imei' => 'DEMO-GPS-0003',
            'sim' => '894302100000000003',
            'latitude' => -12.0671,
            'longitude' => -77.0370,
        ],
        [
            'documento' => '20609999995',
            'cliente' => 'Cliente Demo GPS Callao',
            'placa' => 'DEM-004',
            'marca' => 'Mercedes-Benz',
            'modelo' => 'Sprinter',
            'imei' => 'DEMO-GPS-0004',
            'sim' => '894302100000000004',
            'latitude' => -12.0350,
            'longitude' => -77.0280,
        ],
    ];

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

            foreach (self::FLOWS as $flow) {
                $this->seedFlow($empresa, $flow);
            }
        });
    }

    /**
     * @param  array{documento: string, cliente: string, placa: string, marca: string, modelo: string, imei: string, sim: string, latitude: float, longitude: float}  $flow
     */
    private function seedFlow(Empresa $empresa, array $flow): void
    {
        $cliente = Cliente::query()->firstOrCreate(
            [
                'empresa_id' => $empresa->id,
                'numero_documento' => $flow['documento'],
            ],
            [
                'tipo_documento' => 'RUC',
                'razon_social' => $flow['cliente'],
                'nombre_comercial' => 'Demo GPS',
                'estado' => 'activo',
            ],
        );

        $vehiculo = Vehiculo::query()->firstOrCreate(
            [
                'empresa_id' => $empresa->id,
                'placa' => $flow['placa'],
            ],
            [
                'cliente_id' => $cliente->id,
                'marca' => $flow['marca'],
                'modelo' => $flow['modelo'],
                'estado_servicio' => 'activo',
            ],
        );

        $device = GpsDevice::query()->firstOrCreate(
            [
                'empresa_id' => $empresa->id,
                'imei' => $flow['imei'],
            ],
            [
                'device_type' => 'simulator',
                'status' => 'active',
            ],
        );

        $this->installDemoDeviceIfAvailable($empresa, $device, $vehiculo, $flow['sim']);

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
                'latitude' => $flow['latitude'],
                'longitude' => $flow['longitude'],
                'speed' => 36.5,
                'accuracy' => 8,
                'heading' => 90,
                'timestamp' => now()->subMinute(),
            ]);
        }
    }

    private function installDemoDeviceIfAvailable(Empresa $empresa, GpsDevice $device, Vehiculo $vehiculo, string $sim): void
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
            'sim' => $sim,
            'operador' => 'CLARO',
            'tecnologia' => '4G',
            'fecha_instalacion' => now()->toDateString(),
            'tipo_vigencia' => 'anual',
            'periodo_meses' => 12,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
        ]);
    }
}
