<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Models\Vehiculo;
use Database\Seeders\DemoGpsFlowSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoGpsFlowSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_demo_gps_flow_seeder_is_idempotent_and_creates_four_active_tracking_flows(): void
    {
        $this->seed(DemoGpsFlowSeeder::class);

        $empresa = Empresa::query()->where('ruc', '20609999991')->firstOrFail();

        $flows = [
            ['documento' => '20609999992', 'placa' => 'DEM-001', 'imei' => 'DEMO-GPS-0001', 'latitude' => -12.0464, 'longitude' => -77.0428],
            ['documento' => '20609999993', 'placa' => 'DEM-002', 'imei' => 'DEMO-GPS-0002', 'latitude' => -12.0553, 'longitude' => -77.0451],
            ['documento' => '20609999994', 'placa' => 'DEM-003', 'imei' => 'DEMO-GPS-0003', 'latitude' => -12.0671, 'longitude' => -77.0370],
            ['documento' => '20609999995', 'placa' => 'DEM-004', 'imei' => 'DEMO-GPS-0004', 'latitude' => -12.0350, 'longitude' => -77.0280],
        ];

        foreach ($flows as $flow) {
            $cliente = Cliente::query()
                ->where('empresa_id', $empresa->id)
                ->where('numero_documento', $flow['documento'])
                ->firstOrFail();
            $vehiculo = Vehiculo::query()
                ->where('empresa_id', $empresa->id)
                ->where('placa', $flow['placa'])
                ->firstOrFail();
            $device = GpsDevice::query()
                ->where('empresa_id', $empresa->id)
                ->where('imei', $flow['imei'])
                ->firstOrFail();
            $installation = GpsInstallation::query()
                ->byEmpresa($empresa->id)
                ->active()
                ->where('gps_device_id', $device->id)
                ->firstOrFail();
            $session = GpsSession::query()
                ->byEmpresa($empresa->id)
                ->active()
                ->where('device_id', $device->id)
                ->firstOrFail();
            $point = GpsPoint::query()
                ->where('empresa_id', $empresa->id)
                ->where('session_id', $session->id)
                ->where('device_id', $device->id)
                ->firstOrFail();

            $this->assertSame($cliente->id, $vehiculo->cliente_id);
            $this->assertSame('simulator', $device->device_type);
            $this->assertSame('active', $device->status);
            $this->assertSame($vehiculo->id, $installation->vehiculo_id);
            $this->assertSame($device->imei, $installation->imei);
            $this->assertSame((string) $vehiculo->id, $session->vehicle_id);
            $this->assertEqualsWithDelta($flow['latitude'], (float) $point->latitude, 0.0001);
            $this->assertEqualsWithDelta($flow['longitude'], (float) $point->longitude, 0.0001);
            $this->assertTrue($point->timestamp->isAfter(now()->subMinutes(5)));
        }

        $counts = [
            'clientes' => Cliente::query()->where('empresa_id', $empresa->id)->count(),
            'vehiculos' => Vehiculo::query()->where('empresa_id', $empresa->id)->count(),
            'devices' => GpsDevice::query()->where('empresa_id', $empresa->id)->count(),
            'installations' => GpsInstallation::query()->where('empresa_id', $empresa->id)->count(),
            'sessions' => GpsSession::query()->where('empresa_id', $empresa->id)->count(),
            'points' => GpsPoint::query()->where('empresa_id', $empresa->id)->count(),
        ];

        $this->seed(DemoGpsFlowSeeder::class);

        $this->assertSame($counts, [
            'clientes' => Cliente::query()->where('empresa_id', $empresa->id)->count(),
            'vehiculos' => Vehiculo::query()->where('empresa_id', $empresa->id)->count(),
            'devices' => GpsDevice::query()->where('empresa_id', $empresa->id)->count(),
            'installations' => GpsInstallation::query()->where('empresa_id', $empresa->id)->count(),
            'sessions' => GpsSession::query()->where('empresa_id', $empresa->id)->count(),
            'points' => GpsPoint::query()->where('empresa_id', $empresa->id)->count(),
        ]);
        $this->assertSame(4, GpsInstallation::query()
            ->byEmpresa($empresa->id)
            ->active()
            ->count());
    }
}
