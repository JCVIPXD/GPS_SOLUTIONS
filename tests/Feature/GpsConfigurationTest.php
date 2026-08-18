<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\User;
use App\Models\Vehiculo;
use App\Services\GpsInstallationService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class GpsConfigurationTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private Vehiculo $vehiculo;

    private GpsDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Configuracion GPS',
            'ruc' => '20111111111',
            'estado' => 'activo',
        ]);

        $cliente = Cliente::create([
            'empresa_id' => $this->empresa->id,
            'tipo_documento' => 'RUC',
            'numero_documento' => '20444444444',
            'razon_social' => 'Cliente de Prueba',
            'estado' => 'activo',
        ]);

        $this->vehiculo = Vehiculo::create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $cliente->id,
            'placa' => 'ABC-123',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'estado_servicio' => 'activo',
        ]);

        $this->device = $this->makeDevice('GPS-CONFIG-0001');
    }

    public function test_device_resolves_its_current_installation_and_vehicle(): void
    {
        $installation = GpsInstallation::create([
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $this->device->id,
            'imei' => $this->device->imei,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'status' => 'installed',
            'es_activa' => true,
        ]);

        $this->assertTrue($this->device->fresh()->activeInstallation->is($installation));
        $this->assertSame('ABC-123', $installation->vehiculo->placa);
        $this->assertTrue($this->vehiculo->activeGpsInstallation->is($installation));
    }

    public function test_installation_service_replaces_active_associations_and_preserves_history(): void
    {
        $service = app(GpsInstallationService::class);

        $old = $service->install($this->device, $this->vehiculo, $this->installationPayload());
        $replacement = $service->install(
            $this->makeDevice('GPS-CONFIG-0002'),
            $this->vehiculo,
            $this->installationPayload(['sim' => '894302100000000002']),
        );

        $this->assertSame('removed', $old->refresh()->status);
        $this->assertFalse($old->es_activa);
        $this->assertNotNull($old->removed_at);
        $this->assertSame('installed', $replacement->status);
        $this->assertTrue($replacement->es_activa);
        $this->assertSame(2, GpsInstallation::count());
    }

    public function test_installation_service_rejects_vehicle_from_other_empresa(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena',
            'ruc' => '20999999999',
            'estado' => 'activo',
        ]);

        $otherVehicle = Vehiculo::create([
            'empresa_id' => $otherEmpresa->id,
            'placa' => 'XYZ-987',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'estado_servicio' => 'activo',
        ]);

        $this->expectException(AuthorizationException::class);

        app(GpsInstallationService::class)->install(
            $this->device,
            $otherVehicle,
            $this->installationPayload(),
        );
    }

    public function test_installation_service_rejects_a_mismatched_imei(): void
    {
        $this->expectException(ValidationException::class);

        app(GpsInstallationService::class)->install(
            $this->device,
            $this->vehiculo,
            $this->installationPayload(['imei' => 'IMEI-QUE-NO-CORRESPONDE']),
        );
    }

    public function test_installation_service_rejects_imei_change_when_device_has_active_installation(): void
    {
        app(GpsInstallationService::class)->install(
            $this->device,
            $this->vehiculo,
            $this->installationPayload(),
        );

        $this->expectException(ValidationException::class);

        app(GpsInstallationService::class)->updateDevice($this->device, [
            'imei' => 'GPS-CONFIG-CHANGED',
            'device_type' => 'simulator',
            'status' => 'offline',
        ]);
    }

    public function test_installation_service_uses_updated_imei_for_a_later_installation(): void
    {
        $service = app(GpsInstallationService::class);

        $updatedDevice = $service->updateDevice($this->device, [
            'imei' => 'GPS-CONFIG-UPDATED-BEFORE-INSTALL',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);
        $installation = $service->install($updatedDevice, $this->vehiculo, $this->installationPayload());

        $this->assertSame('GPS-CONFIG-UPDATED-BEFORE-INSTALL', $updatedDevice->imei);
        $this->assertSame('GPS-CONFIG-UPDATED-BEFORE-INSTALL', $installation->imei);
    }

    public function test_installation_model_rejects_a_second_active_assignment(): void
    {
        GpsInstallation::create([
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $this->device->id,
            'imei' => $this->device->imei,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'status' => 'installed',
            'es_activa' => true,
        ]);

        $otherDevice = $this->makeDevice('GPS-CONFIG-0003');

        $this->expectException(ValidationException::class);

        GpsInstallation::create([
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $otherDevice->id,
            'imei' => $otherDevice->imei,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'status' => 'installed',
            'es_activa' => true,
        ]);
    }

    public function test_database_rejects_two_active_installations_for_one_vehicle(): void
    {
        DB::table('gps_instalaciones')->insert($this->rawInstallationRow($this->device));

        $this->expectException(QueryException::class);

        DB::table('gps_instalaciones')->insert(
            $this->rawInstallationRow($this->makeDevice('GPS-CONFIG-0004')),
        );
    }

    public function test_vehiculo_model_rejects_cliente_from_other_empresa(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Cliente Ajena',
            'ruc' => '20888888888',
            'estado' => 'activo',
        ]);

        $otherCliente = Cliente::create([
            'empresa_id' => $otherEmpresa->id,
            'tipo_documento' => 'RUC',
            'numero_documento' => '20777777777',
            'razon_social' => 'Cliente Ajeno',
            'estado' => 'activo',
        ]);

        $this->expectException(ValidationException::class);

        Vehiculo::create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $otherCliente->id,
            'placa' => 'BAD-001',
            'marca' => 'Toyota',
            'modelo' => 'Yaris',
            'estado_servicio' => 'activo',
        ]);
    }

    public function test_soporte_can_open_configuration_with_only_its_company_devices_and_vehicles(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena Configuracion',
            'ruc' => '20777777777',
            'estado' => 'activo',
        ]);

        GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'GPS-CONFIG-EXTERNO',
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
        ]);

        Vehiculo::create([
            'empresa_id' => $otherEmpresa->id,
            'placa' => 'XYZ-987',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'estado_servicio' => 'activo',
        ]);

        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', hash_file('xxh128', public_path('build/manifest.json')))
            ->get('/configuracion-gps')
            ->assertOk()
            ->assertHeader('X-Inertia', 'true')
            ->assertJsonPath('component', 'Gps/Configuration')
            ->assertJsonCount(1, 'props.devices')
            ->assertJsonCount(1, 'props.vehicles')
            ->assertJsonPath('props.devices.0.imei', 'GPS-CONFIG-0001')
            ->assertJsonPath('props.vehicles.0.placa', 'ABC-123');
    }

    public function test_configuration_selects_a_vehicle_from_the_current_empresa_when_requested(): void
    {
        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', hash_file('xxh128', public_path('build/manifest.json')))
            ->get("/configuracion-gps?vehiculo_id={$this->vehiculo->id}")
            ->assertOk()
            ->assertJsonPath('props.selected_vehicle_id', $this->vehiculo->id);
    }

    public function test_configuration_ignores_a_selected_vehicle_from_another_empresa(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena Seleccion',
            'ruc' => '20222222222',
            'estado' => 'activo',
        ]);

        $otherVehicle = Vehiculo::create([
            'empresa_id' => $otherEmpresa->id,
            'placa' => 'XYZ-123',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'estado_servicio' => 'activo',
        ]);

        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', hash_file('xxh128', public_path('build/manifest.json')))
            ->get("/configuracion-gps?vehiculo_id={$otherVehicle->id}")
            ->assertOk()
            ->assertJsonPath('props.selected_vehicle_id', null)
            ->assertJsonCount(1, 'props.vehicles')
            ->assertJsonPath('props.vehicles.0.id', $this->vehiculo->id);
    }

    public function test_configuration_page_exposes_only_whitelisted_device_and_vehicle_data(): void
    {
        $this->device->update([
            'metadata' => ['access_token' => 'do-not-expose'],
        ]);
        $this->vehiculo->update([
            'vin' => '1HGBH41JXMN109186',
            'motor' => 'MOTOR-PRIVADO',
        ]);

        $installation = GpsInstallation::create([
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $this->device->id,
            'imei' => $this->device->imei,
            'sim' => '894302100000000001',
            'operador' => 'CLARO',
            'tecnologia' => '4G',
            'fecha_instalacion' => now()->toDateString(),
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'precio_instalacion' => 250,
            'precio_renovacion' => 150,
            'observaciones_comerciales' => 'No exponer en configuración.',
            'status' => 'installed',
            'es_activa' => true,
        ]);

        $response = $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->withHeader('X-Inertia', 'true')
            ->withHeader('X-Inertia-Version', hash_file('xxh128', public_path('build/manifest.json')))
            ->get('/configuracion-gps');

        $response->assertOk();

        $this->assertSame([
            'id' => $this->device->id,
            'imei' => 'GPS-CONFIG-0001',
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
            'active_installation' => [
                'id' => $installation->id,
                'status' => 'installed',
                'sim' => '894302100000000001',
                'operador' => 'CLARO',
                'tecnologia' => '4G',
                'fecha_vencimiento' => now()->addYear()->toDateString(),
                'vehicle' => [
                    'id' => $this->vehiculo->id,
                    'placa' => 'ABC-123',
                    'marca' => 'Toyota',
                    'modelo' => 'Hilux',
                ],
            ],
        ], $response->json('props.devices.0'));
        $this->assertSame([
            'id' => $this->vehiculo->id,
            'placa' => 'ABC-123',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
        ], $response->json('props.vehicles.0'));
    }

    public function test_operador_cannot_create_a_gps_device(): void
    {
        $this->actingAs($this->makeUser('Operador'))
            ->post('/configuracion-gps/dispositivos', $this->devicePayload())
            ->assertForbidden();
    }

    public function test_soporte_can_create_a_device_for_its_company(): void
    {
        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->post('/configuracion-gps/dispositivos', $this->devicePayload())
            ->assertRedirect(route('gps.configuration.index'));

        $this->assertDatabaseHas('gps_devices', [
            'empresa_id' => $this->empresa->id,
            'imei' => 'GPS-CONFIG-NEW-01',
            'device_type' => 'mqtt',
            'status' => 'active',
        ]);
    }

    public function test_device_creation_rejects_an_empty_or_whitespace_imei(): void
    {
        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->from('/configuracion-gps')
            ->post('/configuracion-gps/dispositivos', $this->devicePayload(['imei' => '   ']))
            ->assertRedirect('/configuracion-gps')
            ->assertSessionHasErrors('imei');
    }

    public function test_soporte_can_update_a_device_from_its_company(): void
    {
        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->patch("/configuracion-gps/dispositivos/{$this->device->id}", [
                'imei' => 'GPS-CONFIG-UPDATED',
                'device_type' => 'simulator',
                'status' => 'offline',
            ])
            ->assertRedirect(route('gps.configuration.index'));

        $this->assertDatabaseHas('gps_devices', [
            'id' => $this->device->id,
            'empresa_id' => $this->empresa->id,
            'imei' => 'GPS-CONFIG-UPDATED',
            'device_type' => 'simulator',
            'status' => 'offline',
        ]);
    }

    public function test_soporte_cannot_change_imei_of_a_device_with_an_active_installation(): void
    {
        $installation = app(GpsInstallationService::class)->install(
            $this->device,
            $this->vehiculo,
            $this->installationPayload(),
        );

        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->from('/configuracion-gps')
            ->patch("/configuracion-gps/dispositivos/{$this->device->id}", [
                'imei' => 'GPS-CONFIG-CHANGED',
                'device_type' => 'simulator',
                'status' => 'offline',
            ])
            ->assertRedirect('/configuracion-gps')
            ->assertSessionHasErrors('imei');

        $this->assertSame('GPS-CONFIG-0001', $this->device->fresh()->imei);
        $this->assertSame('GPS-CONFIG-0001', $installation->fresh()->imei);
    }

    public function test_soporte_can_update_non_imei_attributes_of_a_device_with_an_active_installation(): void
    {
        $installation = app(GpsInstallationService::class)->install(
            $this->device,
            $this->vehiculo,
            $this->installationPayload(),
        );

        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->patch("/configuracion-gps/dispositivos/{$this->device->id}", [
                'imei' => 'GPS-CONFIG-0001',
                'device_type' => 'simulator',
                'status' => 'offline',
            ])
            ->assertRedirect(route('gps.configuration.index'));

        $this->assertDatabaseHas('gps_devices', [
            'id' => $this->device->id,
            'imei' => 'GPS-CONFIG-0001',
            'device_type' => 'simulator',
            'status' => 'offline',
        ]);
        $this->assertSame('GPS-CONFIG-0001', $installation->fresh()->imei);
    }

    public function test_soporte_cannot_update_a_device_from_another_company(): void
    {
        $otherDevice = $this->createDeviceForOtherEmpresa();

        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->patch("/configuracion-gps/dispositivos/{$otherDevice->id}", $this->devicePayload())
            ->assertNotFound();
    }

    public function test_soporte_can_install_a_company_device_on_a_company_vehicle(): void
    {
        $response = $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->post('/configuracion-gps/instalaciones', $this->installationRequestPayload())
            ->assertRedirect();

        $installation = GpsInstallation::query()->sole();

        $response->assertRedirect(route('gps.configuration.installations.commission', ['installation' => $installation->id]));

        $this->assertDatabaseHas('gps_instalaciones', [
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $this->device->id,
            'imei' => 'GPS-CONFIG-0001',
            'status' => 'installed',
            'es_activa' => true,
        ]);
    }

    public function test_soporte_cannot_install_a_device_on_a_vehicle_from_another_company(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena Instalacion',
            'ruc' => '20666666666',
            'estado' => 'activo',
        ]);

        $otherVehicle = Vehiculo::create([
            'empresa_id' => $otherEmpresa->id,
            'placa' => 'UVW-456',
            'marca' => 'Scania',
            'modelo' => 'R500',
            'estado_servicio' => 'activo',
        ]);

        $this->actingAs($this->makeUser('Soporte Tecnico'))
            ->post('/configuracion-gps/instalaciones', $this->installationRequestPayload([
                'vehiculo_id' => $otherVehicle->id,
            ]))
            ->assertNotFound();
    }

    public function test_soporte_can_suspend_and_remove_a_company_installation(): void
    {
        $installation = app(GpsInstallationService::class)->install(
            $this->device,
            $this->vehiculo,
            $this->installationPayload(),
        );

        $user = $this->makeUser('Soporte Tecnico');

        $this->actingAs($user)
            ->patch("/configuracion-gps/instalaciones/{$installation->id}/suspend")
            ->assertRedirect(route('gps.configuration.index'));

        $this->assertDatabaseHas('gps_instalaciones', [
            'id' => $installation->id,
            'status' => 'suspended',
            'es_activa' => false,
        ]);

        $this->actingAs($user)
            ->patch("/configuracion-gps/instalaciones/{$installation->id}/remove")
            ->assertRedirect(route('gps.configuration.index'));

        $this->assertDatabaseHas('gps_instalaciones', [
            'id' => $installation->id,
            'status' => 'removed',
            'es_activa' => false,
        ]);

        $this->assertNotNull($installation->fresh()->removed_at);
    }

    private function makeDevice(string $imei): GpsDevice
    {
        return GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => $imei,
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
        ]);
    }

    private function makeUser(string $role): User
    {
        $user = User::create([
            'empresa_id' => $this->empresa->id,
            'name' => "Usuario {$role}",
            'email' => strtolower(str_replace(' ', '', $role)).'-configuracion@test.com',
            'estado' => 'activo',
            'password' => Hash::make('secret-pass'),
        ]);

        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function devicePayload(array $overrides = []): array
    {
        return array_merge([
            'imei' => 'GPS-CONFIG-NEW-01',
            'device_type' => 'mqtt',
            'status' => 'active',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function installationRequestPayload(array $overrides = []): array
    {
        return array_merge([
            'gps_device_id' => $this->device->id,
            'vehiculo_id' => $this->vehiculo->id,
            ...$this->installationPayload(),
        ], $overrides);
    }

    private function createDeviceForOtherEmpresa(): GpsDevice
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena Dispositivo',
            'ruc' => '20555555555',
            'estado' => 'activo',
        ]);

        return GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'GPS-CONFIG-FOREIGN',
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
        ]);
    }

    private function installationPayload(array $overrides = []): array
    {
        return array_merge([
            'sim' => '894302100000000001',
            'operador' => 'CLARO',
            'tecnologia' => '4G',
            'fecha_instalacion' => now()->toDateString(),
            'fecha_vencimiento' => now()->addYear()->toDateString(),
        ], $overrides);
    }

    /**
     * @return array<string, mixed>
     */
    private function rawInstallationRow(GpsDevice $device): array
    {
        return [
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => $device->imei,
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'status' => 'installed',
            'es_activa' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
