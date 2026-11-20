<?php

namespace Database\Seeders;

use App\Models\Empresa;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Empresa por defecto + usuario administrador inicial (Fase 1).
 *
 * Idempotente: reutiliza la empresa existente (cargada por
 * database/erp_gps_base_mysql8.sql) y crea/actualiza el admin por email.
 */
class EmpresaAdminSeeder extends Seeder
{
    public function run(): void
    {
        $empresa = Empresa::firstOrCreate(
            ['ruc' => '20609999991'],
            [
                'razon_social' => 'GPS SOLUTIONS S.A.C.',
                'nombre_comercial' => 'GPS Solutions ERP',
                'telefono' => '+51 900 000 000',
                'correo' => 'operaciones@gpssolutions.pe',
                'direccion' => 'Lima, Peru',
                'estado' => 'activo',
            ],
        );

        $admin = User::firstOrCreate(
            ['empresa_id' => $empresa->id, 'email' => 'admin@gpssolutions.pe'],
            [
                'name' => 'Administrador',
                'estado' => 'activo',
                'password' => Hash::make(config('app.seed_admin_password', 'admin123456')),
                'email_verified_at' => now(),
            ],
        );

        $admin->syncRoles(['Administrador']);

        $this->command?->info("Admin listo: admin@gpssolutions.pe (empresa #{$empresa->id})");
    }
}
