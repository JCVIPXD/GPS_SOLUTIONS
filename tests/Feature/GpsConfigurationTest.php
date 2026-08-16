<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\Vehiculo;
use App\Services\GpsInstallationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    private function makeDevice(string $imei): GpsDevice
    {
        return GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => $imei,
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
