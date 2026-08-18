<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\GpsInstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class GpsCommissioningTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private Vehiculo $vehicle;

    private GpsDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Comision GPS',
            'ruc' => '20333333333',
            'estado' => 'activo',
        ]);
        $this->vehicle = Vehiculo::create([
            'empresa_id' => $this->empresa->id,
            'placa' => 'COM-123',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'estado_servicio' => 'activo',
        ]);
        $this->device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'GPS-COMMISSION-0001',
            'device_type' => 'simulator',
            'status' => 'active',
            'battery_level' => 84,
            'last_ping_at' => now()->subMinutes(2)->startOfSecond(),
            'metadata' => ['secret' => 'do-not-expose'],
        ]);
    }

    public function test_commissioning_page_exposes_only_the_minimum_current_telemetry(): void
    {
        $installation = $this->installDevice();
        $session = $this->activeSession();
        $pointTimestamp = now()->subMinutes(4)->startOfSecond();

        GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'speed' => 28.5,
            'accuracy' => 7.5,
            'timestamp' => $pointTimestamp,
        ]);

        $this->actingAs($this->makeUser())
            ->get(route('gps.configuration.installations.commission', ['installation' => $installation->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gps/Commissioning')
                ->where('installation', [
                    'id' => $installation->id,
                    'status' => 'installed',
                    'fecha_instalacion' => now()->toDateString(),
                    'fecha_vencimiento' => now()->addYear()->toDateString(),
                ])
                ->where('vehicle', [
                    'id' => $this->vehicle->id,
                    'placa' => 'COM-123',
                    'marca' => 'Toyota',
                    'modelo' => 'Hilux',
                ])
                ->where('device', [
                    'imei' => 'GPS-COMMISSION-0001',
                    'device_type' => 'simulator',
                    'status' => 'active',
                    'battery_level' => 84,
                    'last_ping_at' => $this->device->last_ping_at->toIso8601String(),
                ])
                ->where('active_session', [
                    'id' => $session->id,
                    'status' => 'active',
                    'started_at' => $session->started_at->toIso8601String(),
                ])
                ->where('last_point', [
                    'timestamp' => $pointTimestamp->toIso8601String(),
                    'latitude' => -12.0464,
                    'longitude' => -77.0428,
                    'speed' => 28.5,
                    'accuracy' => 7.5,
                ])
            );
    }

    public function test_commissioning_page_exposes_no_telemetry_while_waiting_for_first_communication(): void
    {
        $installation = $this->installDevice();

        $this->actingAs($this->makeUser())
            ->get(route('gps.configuration.installations.commission', ['installation' => $installation->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Gps/Commissioning')
                ->where('active_session', null)
                ->where('last_point', null)
            );
    }

    public function test_commissioning_page_exposes_an_old_point_for_the_client_to_mark_as_not_recent(): void
    {
        $installation = $this->installDevice();
        $session = $this->activeSession();
        $pointTimestamp = now()->subMinutes(16)->startOfSecond();

        GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => $pointTimestamp,
        ]);

        $this->actingAs($this->makeUser())
            ->get(route('gps.configuration.installations.commission', ['installation' => $installation->id]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('last_point.timestamp', $pointTimestamp->toIso8601String())
            );
    }

    public function test_commissioning_page_returns_not_found_for_an_installation_from_another_empresa(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena Comision',
            'ruc' => '20444444444',
            'estado' => 'activo',
        ]);
        $otherVehicle = Vehiculo::create([
            'empresa_id' => $otherEmpresa->id,
            'placa' => 'AJN-456',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'estado_servicio' => 'activo',
        ]);
        $otherDevice = GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'GPS-COMMISSION-FOREIGN',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);
        $otherInstallation = app(GpsInstallationService::class)->install($otherDevice, $otherVehicle, $this->installationPayload());

        $this->actingAs($this->makeUser())
            ->get(route('gps.configuration.installations.commission', ['installation' => $otherInstallation->id]))
            ->assertNotFound();
    }

    public function test_commissioning_page_returns_not_found_when_a_legacy_installation_vehicle_is_not_resolvable(): void
    {
        $installation = $this->installDevice();
        $this->vehicle->delete();

        $this->actingAs($this->makeUser())
            ->get(route('gps.configuration.installations.commission', ['installation' => $installation->id]))
            ->assertNotFound();
    }

    private function installDevice(): GpsInstallation
    {
        return app(GpsInstallationService::class)->install($this->device, $this->vehicle, $this->installationPayload());
    }

    private function activeSession(): GpsSession
    {
        return GpsSession::create([
            'empresa_id' => $this->empresa->id,
            'device_id' => $this->device->id,
            'vehicle_id' => (string) $this->vehicle->id,
            'started_at' => now()->subMinutes(5)->startOfSecond(),
            'status' => 'active',
        ]);
    }

    private function makeUser(): User
    {
        $user = User::create([
            'empresa_id' => $this->empresa->id,
            'name' => 'Soporte Comision',
            'email' => 'soporte-comision@test.com',
            'estado' => 'activo',
            'password' => Hash::make('secret-pass'),
        ]);

        $user->assignRole('Soporte Tecnico');

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function installationPayload(): array
    {
        return [
            'sim' => '894302100000000001',
            'operador' => 'CLARO',
            'tecnologia' => '4G',
            'fecha_instalacion' => now()->toDateString(),
            'fecha_vencimiento' => now()->addYear()->toDateString(),
        ];
    }
}
