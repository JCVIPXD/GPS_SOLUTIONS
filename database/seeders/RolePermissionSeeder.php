<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Roles y permisos del sistema (doc §9).
 *
 * Genera un permiso por modulo y accion (`<modulo>.<accion>`) y asigna los
 * permisos a los 4 roles oficiales. Idempotente: usa firstOrCreate.
 */
class RolePermissionSeeder extends Seeder
{
    /**
     * Modulos del sistema. Los nombres `.ver` coinciden con el middleware
     * `permission:<modulo>.ver` declarado en routes/web.php.
     */
    private const MODULOS = [
        'empresas',
        'clientes',
        'vehiculos',
        'pagos',
        'renovaciones',
        'contratos',
        'certificados',
        'inventario',
        'monitoreo',
        'historial-tecnico',
        'cobranza',
        'camaras',
        'incidencias',
        'mantenimientos',
        'auditoria',
        'reportes',
    ];

    private const ACCIONES = ['ver', 'crear', 'editar', 'eliminar'];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        DB::transaction(function () {
            // 1. Crear todos los permisos.
            foreach (self::MODULOS as $modulo) {
                foreach (self::ACCIONES as $accion) {
                    Permission::firstOrCreate([
                        'name' => "{$modulo}.{$accion}",
                        'guard_name' => 'web',
                    ]);
                }
            }

            // 2. Roles.
            $admin = Role::firstOrCreate(['name' => 'Administrador', 'guard_name' => 'web']);
            $soporte = Role::firstOrCreate(['name' => 'Soporte Tecnico', 'guard_name' => 'web']);
            $cobranza = Role::firstOrCreate(['name' => 'Cobranza', 'guard_name' => 'web']);
            $operador = Role::firstOrCreate(['name' => 'Operador', 'guard_name' => 'web']);

            // Administrador: acceso total.
            $admin->syncPermissions(Permission::all());

            // Soporte Tecnico: vehiculos, GPS, incidencias, mantenimientos, historial tecnico.
            $soporte->syncPermissions(array_merge(
                $this->permisosDe([
                    'vehiculos', 'incidencias', 'mantenimientos', 'camaras', 'inventario',
                ], self::ACCIONES),
                $this->permisosDe(['monitoreo', 'historial-tecnico'], ['ver']),
            ));

            // Cobranza: clientes, pagos, renovaciones, alertas, reportes financieros.
            $cobranza->syncPermissions(array_merge(
                $this->permisosDe([
                    'clientes', 'pagos', 'renovaciones', 'contratos', 'certificados',
                ], self::ACCIONES),
                $this->permisosDe(['cobranza', 'reportes'], ['ver']),
            ));

            // Operador: consulta/lectura controlada.
            $operador->syncPermissions($this->permisosDe([
                'clientes', 'vehiculos', 'pagos', 'renovaciones', 'monitoreo',
                'reportes', 'historial-tecnico',
            ], ['ver']));
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Devuelve los nombres de permiso para los modulos y acciones indicados.
     *
     * @param  array<int, string>  $modulos
     * @param  array<int, string>  $acciones
     * @return array<int, string>
     */
    private function permisosDe(array $modulos, array $acciones): array
    {
        $permisos = [];

        foreach ($modulos as $modulo) {
            foreach ($acciones as $accion) {
                $permisos[] = "{$modulo}.{$accion}";
            }
        }

        return $permisos;
    }
}
