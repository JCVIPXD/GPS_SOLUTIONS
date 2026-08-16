<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AuthFlowTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Test',
            'ruc' => '20123456789',
            'estado' => 'activo',
        ]);
    }

    private function makeUser(string $rol, string $estado = 'activo'): User
    {
        $user = User::create([
            'empresa_id' => $this->empresa->id,
            'name' => "Usuario {$rol}",
            'email' => strtolower(str_replace(' ', '', $rol)).'@test.com',
            'estado' => $estado,
            'password' => Hash::make('secret-pass'),
        ]);

        $user->assignRole($rol);

        return $user;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_authenticated_user_can_load_dashboard_without_optional_erp_tables(): void
    {
        $this->assertFalse(Schema::hasTable('videovigilancias'));
        $this->assertFalse(Schema::hasTable('pagos'));
        $this->assertFalse(Schema::hasTable('incidencias'));

        $this->actingAs($this->makeUser('Administrador'))
            ->get('/dashboard')
            ->assertOk();
    }

    public function test_user_can_authenticate_and_access_is_audited(): void
    {
        $admin = $this->makeUser('Administrador');

        $response = $this->post('/login', [
            'email' => $admin->email,
            'password' => 'secret-pass',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($admin);

        $admin->refresh();
        $this->assertNotNull($admin->last_login_at);
        $this->assertNotNull($admin->last_login_ip);

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'accion' => 'login',
        ]);
    }

    public function test_invalid_credentials_are_rejected(): void
    {
        $admin = $this->makeUser('Administrador');

        $this->post('/login', [
            'email' => $admin->email,
            'password' => 'wrong-pass',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->makeUser('Administrador', estado: 'inactivo');

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'secret-pass',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_admin_can_access_any_module(): void
    {
        $admin = $this->makeUser('Administrador');

        $this->actingAs($admin)->get('/inventario')->assertOk();
        $this->actingAs($admin)->get('/clientes')->assertOk();
    }

    public function test_operador_is_forbidden_from_unauthorized_module(): void
    {
        $operador = $this->makeUser('Operador');

        // Operador tiene clientes.ver pero no inventario.ver.
        $this->actingAs($operador)->get('/clientes')->assertOk();
        $this->actingAs($operador)->get('/inventario')->assertForbidden();
    }

    public function test_authenticated_user_can_logout(): void
    {
        $admin = $this->makeUser('Administrador');

        $this->actingAs($admin)->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $admin->id,
            'accion' => 'logout',
        ]);
    }
}
