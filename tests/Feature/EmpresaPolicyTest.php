<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class EmpresaPolicyTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresaPropia;

    private Empresa $empresaAjena;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);

        $this->empresaPropia = Empresa::create([
            'razon_social' => 'Empresa Propia',
            'ruc' => '20111111111',
            'estado' => 'activo',
        ]);

        $this->empresaAjena = Empresa::create([
            'razon_social' => 'Empresa Ajena',
            'ruc' => '20222222222',
            'estado' => 'activo',
        ]);
    }

    private function makeUser(?Empresa $empresa, string $rol, array $permisosDirectos = [], string $estado = 'activo'): User
    {
        $user = User::create([
            'empresa_id' => $empresa?->id,
            'name' => "Usuario {$rol}-".uniqid(),
            'email' => 'user-'.uniqid().'@test.com',
            'estado' => $estado,
            'password' => Hash::make('secret-pass'),
        ]);

        $user->assignRole($rol);

        if ($permisosDirectos !== []) {
            $user->givePermissionTo($permisosDirectos);
        }

        return $user;
    }

    public function test_administrador_global_puede_ver_actualizar_y_eliminar_cualquier_empresa(): void
    {
        $admin = $this->makeUser($this->empresaPropia, 'Administrador');

        $this->assertTrue($admin->can('view', $this->empresaPropia));
        $this->assertTrue($admin->can('view', $this->empresaAjena));
        $this->assertTrue($admin->can('update', $this->empresaAjena));
        $this->assertTrue($admin->can('delete', $this->empresaAjena));
        $this->assertTrue($admin->can('create', Empresa::class));
    }

    public function test_usuario_con_permiso_puede_gestionar_solo_su_propia_empresa(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador', [
            'empresas.ver',
            'empresas.editar',
            'empresas.eliminar',
        ]);

        $this->assertTrue($usuario->can('view', $this->empresaPropia));
        $this->assertTrue($usuario->can('update', $this->empresaPropia));
        $this->assertTrue($usuario->can('delete', $this->empresaPropia));
    }

    public function test_usuario_con_permiso_no_puede_gestionar_empresa_ajena(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador', [
            'empresas.ver',
            'empresas.editar',
            'empresas.eliminar',
        ]);

        $this->assertFalse($usuario->can('view', $this->empresaAjena));
        $this->assertFalse($usuario->can('update', $this->empresaAjena));
        $this->assertFalse($usuario->can('delete', $this->empresaAjena));
    }

    public function test_usuario_sin_permiso_no_puede_gestionar_ni_siquiera_su_propia_empresa(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador');

        $this->assertFalse($usuario->can('view', $this->empresaPropia));
        $this->assertFalse($usuario->can('update', $this->empresaPropia));
        $this->assertFalse($usuario->can('delete', $this->empresaPropia));
        $this->assertFalse($usuario->can('create', Empresa::class));
    }

    public function test_usuario_con_permiso_de_creacion_puede_crear_empresas(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador', ['empresas.crear']);

        $this->assertTrue($usuario->can('create', Empresa::class));
    }

    public function test_usuario_sin_empresa_asignada_no_puede_ver_ninguna_empresa(): void
    {
        $usuario = $this->makeUser(null, 'Operador', [
            'empresas.ver',
            'empresas.editar',
            'empresas.eliminar',
        ]);

        $this->assertFalse($usuario->can('view', $this->empresaPropia));
        $this->assertFalse($usuario->can('view', $this->empresaAjena));
        $this->assertFalse($usuario->can('update', $this->empresaPropia));
        $this->assertFalse($usuario->can('delete', $this->empresaPropia));
    }

    public function test_usuario_inactivo_no_tiene_ninguna_autorizacion(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador', [
            'empresas.ver',
            'empresas.editar',
            'empresas.eliminar',
            'empresas.crear',
        ], 'inactivo');

        $this->assertFalse($usuario->can('view', $this->empresaPropia));
        $this->assertFalse($usuario->can('update', $this->empresaPropia));
        $this->assertFalse($usuario->can('delete', $this->empresaPropia));
        $this->assertFalse($usuario->can('create', Empresa::class));
        $this->assertFalse($usuario->can('viewAny', Empresa::class));
    }

    public function test_administrador_inactivo_no_tiene_autorizacion(): void
    {
        $admin = $this->makeUser($this->empresaPropia, 'Administrador', [], 'inactivo');

        $this->assertFalse($admin->can('view', $this->empresaAjena));
        $this->assertFalse($admin->can('update', $this->empresaAjena));
        $this->assertFalse($admin->can('delete', $this->empresaAjena));
    }

    public function test_comparacion_de_empresa_id_funciona_con_tipos_mixtos(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador', [
            'empresas.ver',
        ]);

        // Simula que empresa_id llega como string (p. ej. desde un request
        // HTTP) para validar que la comparacion no es afectada por el tipo.
        $usuario->empresa_id = (string) $this->empresaPropia->id;

        $this->assertTrue($usuario->can('view', $this->empresaPropia));
    }

    public function test_usuario_con_permiso_puede_listar_empresas(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador', ['empresas.ver']);

        $this->assertTrue($usuario->can('viewAny', Empresa::class));
    }

    public function test_usuario_sin_permiso_no_puede_listar_empresas(): void
    {
        $usuario = $this->makeUser($this->empresaPropia, 'Operador');

        $this->assertFalse($usuario->can('viewAny', Empresa::class));
    }
}
