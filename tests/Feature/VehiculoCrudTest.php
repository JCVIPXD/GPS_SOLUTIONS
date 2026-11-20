<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VehiculoCrudTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Vehículos Test',
            'ruc' => '20888888888',
            'estado' => 'activo',
        ]);
    }

    public function test_support_can_create_and_update_a_vehicle_for_a_customer_in_its_empresa(): void
    {
        $cliente = $this->makeCliente($this->empresa);
        $user = $this->makeUser($this->empresa, 'Soporte Tecnico');
        $payload = $this->vehiclePayload($cliente->id);

        $this->actingAs($user)->post('/vehiculos', $payload)->assertRedirect();

        $vehicle = Vehiculo::query()->sole();
        $this->assertDatabaseHas('vehiculos', [
            'id' => $vehicle->id,
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $cliente->id,
            'placa' => 'ABC-123',
        ]);

        $this->actingAs($user)
            ->patch("/vehiculos/{$vehicle->id}", [...$payload, 'modelo' => 'Hilux SRX'])
            ->assertRedirect(route('vehiculos.expediente', ['id' => $vehicle->id]));

        $this->assertDatabaseHas('vehiculos', ['id' => $vehicle->id, 'modelo' => 'Hilux SRX']);
    }

    public function test_vehicle_customer_and_plate_are_scoped_to_the_empresa(): void
    {
        $cliente = $this->makeCliente($this->empresa);
        $otherEmpresa = Empresa::create(['razon_social' => 'Empresa Ajena Vehículos', 'ruc' => '20999999999', 'estado' => 'activo']);
        $otherCliente = $this->makeCliente($otherEmpresa, '20111222333');
        Vehiculo::create([...$this->vehiclePayload($cliente->id), 'empresa_id' => $this->empresa->id]);
        $user = $this->makeUser($this->empresa, 'Soporte Tecnico');

        $this->actingAs($user)
            ->post('/vehiculos', [...$this->vehiclePayload($cliente->id), 'placa' => 'ABC-123'])
            ->assertSessionHasErrors('placa');

        $this->actingAs($user)
            ->post('/vehiculos', $this->vehiclePayload($otherCliente->id, 'OTR-123'))
            ->assertSessionHasErrors('cliente_id');
    }

    public function test_vehicle_expediente_is_isolated_by_empresa_and_exposes_gps_ready_data(): void
    {
        $cliente = $this->makeCliente($this->empresa);
        $vehicle = Vehiculo::create([...$this->vehiclePayload($cliente->id), 'empresa_id' => $this->empresa->id]);
        $otherEmpresa = Empresa::create(['razon_social' => 'Empresa Expediente Ajena', 'ruc' => '20777777770', 'estado' => 'activo']);
        $otherVehicle = Vehiculo::create([...$this->vehiclePayload($this->makeCliente($otherEmpresa, '20444555666')->id, 'AJN-999'), 'empresa_id' => $otherEmpresa->id]);
        $user = $this->makeUser($this->empresa, 'Soporte Tecnico');

        $this->actingAs($user)
            ->get("/vehiculos/expediente/{$vehicle->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Vehiculos/Expediente')
                ->where('vehiculo.id', $vehicle->id)
                ->where('vehiculo.instalacion_gps', null)
            );

        $this->actingAs($user)->get("/vehiculos/expediente/{$otherVehicle->id}")->assertNotFound();
    }

    private function makeCliente(Empresa $empresa, string $documento = '20123456789'): Cliente
    {
        return Cliente::create([
            'empresa_id' => $empresa->id,
            'tipo_documento' => 'RUC',
            'numero_documento' => $documento,
            'razon_social' => "Cliente {$documento} SAC",
            'estado' => 'activo',
        ]);
    }

    /** @return array<string, mixed> */
    private function vehiclePayload(int $clienteId, string $placa = 'ABC-123'): array
    {
        return [
            'cliente_id' => $clienteId,
            'placa' => $placa,
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'anio' => 2024,
            'color' => 'Blanco',
            'vin' => 'VIN-123456',
            'motor' => 'MTR-123456',
            'estado_servicio' => 'activo',
            'tiene_videovigilancia' => false,
        ];
    }

    private function makeUser(Empresa $empresa, string $role): User
    {
        $user = User::create([
            'empresa_id' => $empresa->id,
            'name' => "Usuario {$role} {$empresa->id}",
            'email' => strtolower(str_replace(' ', '', $role))."-{$empresa->id}-".(User::query()->count() + 1).'@test.com',
            'estado' => 'activo',
            'password' => Hash::make('secret-pass'),
        ]);
        $user->assignRole($role);

        return $user;
    }
}
