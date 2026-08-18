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

class ClienteCrudTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Clientes Test',
            'ruc' => '20555555555',
            'estado' => 'activo',
        ]);
    }

    public function test_cobranza_can_create_and_update_a_cliente_for_its_empresa(): void
    {
        $user = $this->makeUser($this->empresa, 'Cobranza');
        $payload = $this->clientePayload();

        $response = $this->actingAs($user)->post('/clientes', $payload);

        $cliente = Cliente::query()->sole();

        $response->assertRedirect(route('clientes.show', ['cliente' => $cliente->id]));
        $this->assertDatabaseHas('clientes', [
            'empresa_id' => $this->empresa->id,
            'numero_documento' => $payload['numero_documento'],
            'razon_social' => $payload['razon_social'],
        ]);

        $this->actingAs($user)
            ->patch("/clientes/{$cliente->id}", [...$payload, 'razon_social' => 'Cliente Actualizado SAC'])
            ->assertRedirect(route('clientes.show', ['cliente' => $cliente->id]));

        $this->assertDatabaseHas('clientes', [
            'id' => $cliente->id,
            'razon_social' => 'Cliente Actualizado SAC',
        ]);
    }

    public function test_cliente_document_is_unique_only_within_its_empresa(): void
    {
        $payload = $this->clientePayload();
        Cliente::create([...$payload, 'empresa_id' => $this->empresa->id]);

        $this->actingAs($this->makeUser($this->empresa, 'Cobranza'))
            ->post('/clientes', $payload)
            ->assertSessionHasErrors('numero_documento');

        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Clientes Alterna',
            'ruc' => '20666666666',
            'estado' => 'activo',
        ]);

        $this->actingAs($this->makeUser($otherEmpresa, 'Cobranza'))
            ->post('/clientes', $payload)
            ->assertRedirect();

        $this->assertSame(2, Cliente::query()->where('numero_documento', $payload['numero_documento'])->count());
    }

    public function test_cliente_show_is_scoped_to_its_empresa_and_includes_only_its_vehicles(): void
    {
        $cliente = Cliente::create([...$this->clientePayload(), 'empresa_id' => $this->empresa->id]);
        Vehiculo::create([
            'empresa_id' => $this->empresa->id,
            'cliente_id' => $cliente->id,
            'placa' => 'CLI-123',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'estado_servicio' => 'activo',
        ]);

        $otherEmpresa = Empresa::create([
            'razon_social' => 'Empresa Ajena Clientes',
            'ruc' => '20777777777',
            'estado' => 'activo',
        ]);
        $otherCliente = Cliente::create([...$this->clientePayload('20123456789'), 'empresa_id' => $otherEmpresa->id]);
        Vehiculo::create([
            'empresa_id' => $otherEmpresa->id,
            'cliente_id' => $otherCliente->id,
            'placa' => 'AJN-456',
            'marca' => 'Volvo',
            'modelo' => 'FH',
            'estado_servicio' => 'activo',
        ]);

        $this->actingAs($this->makeUser($this->empresa, 'Cobranza'))
            ->get("/clientes/{$cliente->id}")
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('Clientes/Show')
                ->where('cliente.id', $cliente->id)
                ->has('vehiculos', 1)
                ->where('vehiculos.0.placa', 'CLI-123')
            );

        $this->actingAs($this->makeUser($this->empresa, 'Cobranza'))
            ->get("/clientes/{$otherCliente->id}")
            ->assertNotFound();
    }

    public function test_users_without_cliente_permissions_are_forbidden(): void
    {
        $this->actingAs($this->makeUser($this->empresa, 'Soporte Tecnico'))
            ->get('/clientes')
            ->assertForbidden();
    }

    /**
     * @return array<string, string>
     */
    private function clientePayload(string $documento = '20123456780'): array
    {
        return [
            'tipo_documento' => 'RUC',
            'numero_documento' => $documento,
            'razon_social' => 'Cliente Persistente SAC',
            'nombre_comercial' => 'Cliente Persistente',
            'direccion' => 'Av. Principal 123',
            'telefono' => '999111222',
            'correo' => 'cliente@test.com',
            'contacto_pagos' => 'Tesorería',
            'estado' => 'activo',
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
