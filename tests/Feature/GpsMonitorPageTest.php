<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GpsMonitorPageTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Monitoreo Test',
            'ruc' => '20111333555',
            'estado' => 'activo',
        ]);
    }

    private function makeUser(string $rol): User
    {
        $user = User::create([
            'empresa_id' => $this->empresa->id,
            'name' => "Usuario {$rol}",
            'email' => strtolower(str_replace(' ', '', $rol)).'-monitoreo@test.com',
            'estado' => 'activo',
            'password' => Hash::make('secret-pass'),
        ]);

        $user->assignRole($rol);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/monitoreo')->assertRedirect('/login');
    }

    public function test_user_with_permission_can_view_monitoreo_page_with_devices(): void
    {
        $device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-MONITOR-0001',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $session = GpsSession::create([
            'empresa_id' => $this->empresa->id,
            'device_id' => $device->id,
            'vehicle_id' => 'VEH-1',
            'started_at' => now(),
            'status' => 'active',
        ]);

        GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.046,
            'longitude' => -77.043,
            'speed' => 42.5,
            'timestamp' => now(),
        ]);

        $operador = $this->makeUser('Operador');

        $this->actingAs($operador)
            ->get('/monitoreo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gps/Monitor')
                ->has('devices', 1)
                ->where('devices.0.imei', $device->imei)
                ->where('devices.0.active_session.vehicle_id', 'VEH-1')
                ->where('devices.0.active_session.last_point.speed', 42.5)
            );
    }

    public function test_monitor_page_exposes_active_installation_vehicle_for_device_identification(): void
    {
        $device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-MONITOR-INSTALLATION',
            'device_type' => 'hardware_gps',
            'status' => 'active',
        ]);

        $vehicle = Vehiculo::create([
            'empresa_id' => $this->empresa->id,
            'placa' => 'GPS-456',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'estado_servicio' => 'activo',
        ]);

        $installation = GpsInstallation::create([
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $vehicle->id,
            'gps_device_id' => $device->id,
            'imei' => $device->imei,
            'fecha_instalacion' => now()->toDateString(),
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'status' => 'installed',
            'es_activa' => true,
        ]);

        $this->actingAs($this->makeUser('Operador'))
            ->get('/monitoreo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gps/Monitor')
                ->where('devices.0.active_installation.id', $installation->id)
                ->where('devices.0.active_installation.status', 'installed')
                ->where('devices.0.active_installation.vehicle.id', $vehicle->id)
                ->where('devices.0.active_installation.vehicle.placa', 'GPS-456')
            );
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $cobranza = $this->makeUser('Cobranza');

        $this->actingAs($cobranza)->get('/monitoreo')->assertForbidden();
    }
}
