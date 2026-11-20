<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\User;
use App\Models\Vehiculo;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class GpsInstallationAuditRegressionTest extends TestCase
{
    use RefreshDatabase;

    private Vehiculo $vehiculo;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->createBillingTables();

        $empresa = Empresa::create([
            'razon_social' => 'Empresa de pagos',
            'ruc' => '20123456789',
            'estado' => 'activo',
        ]);

        $cliente = Cliente::create([
            'empresa_id' => $empresa->id,
            'tipo_documento' => 'RUC',
            'numero_documento' => '20987654321',
            'razon_social' => 'Cliente de pagos',
            'estado' => 'activo',
        ]);

        $this->vehiculo = Vehiculo::create([
            'empresa_id' => $empresa->id,
            'cliente_id' => $cliente->id,
            'placa' => 'PAY-123',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'estado_servicio' => 'activo',
        ]);
    }

    public function test_payment_renewal_does_not_update_a_removed_installation(): void
    {
        $historical = $this->makeInstallation('PAYMENT-HISTORICAL', 'removed', false, '2026-01-31');
        $current = $this->makeInstallation('PAYMENT-CURRENT', 'installed', true, '2026-02-28');

        $this->actingAs($this->paymentUser())
            ->post(route('pagos.store'), [
                'vehiculoId' => $this->vehiculo->id,
                'tipo' => 'renovacion',
                'fechaPago' => '2026-08-20',
                'monto' => 120,
                'mesCobertura' => '2026-08',
                'banco' => 'BCP',
                'metodo' => 'transferencia',
                'numeroOperacion' => null,
                'observacion' => null,
            ])
            ->assertRedirect(route('vehiculos.expediente', ['id' => $this->vehiculo->id]));

        $this->assertSame('2026-01-31', $historical->fresh()->fecha_vencimiento->toDateString());
        $this->assertSame('2026-08-31', $current->fresh()->fecha_vencimiento->toDateString());
    }

    public function test_alignment_migration_rebuilds_sqlite_legacy_unique_constraints_and_keeps_active_keys_unique(): void
    {
        $device = GpsDevice::create([
            'empresa_id' => $this->vehiculo->empresa_id,
            'imei' => 'LEGACY-DEVICE-001',
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
        ]);

        $this->createLegacyInstallationTable();

        DB::table('gps_instalaciones')->insert([
            'empresa_id' => $this->vehiculo->empresa_id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => $device->imei,
            'fecha_vencimiento' => '2026-12-31',
            'precio_renovacion' => 150,
            'status' => 'installed',
            'es_activa' => true,
            'legacy_reference' => 'ERP-100',
        ]);

        $migration = require database_path('migrations/2026_08_15_010100_align_gps_installations_with_devices.php');
        $migration->up();

        $this->assertDatabaseHas('gps_instalaciones', [
            'legacy_reference' => 'ERP-100',
            'imei' => 'LEGACY-DEVICE-001',
        ]);
        $this->assertTrue(Schema::hasColumn('gps_instalaciones', 'legacy_reference'));
        $this->assertTrue($this->indexIsUnique('gps_instalaciones_legacy_reference_index', false));
        $this->assertSame(['legacy_reference'], $this->indexColumns('gps_instalaciones_legacy_reference_index'));
        $this->assertTrue($this->indexIsUnique('gps_instalaciones_active_vehicle_unique', true));
        $this->assertTrue($this->indexIsUnique('gps_instalaciones_active_device_unique', true));

        DB::table('gps_instalaciones')->insert([
            'empresa_id' => $this->vehiculo->empresa_id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => $device->imei,
            'fecha_vencimiento' => '2025-12-31',
            'precio_renovacion' => 150,
            'status' => 'removed',
            'es_activa' => false,
            'legacy_reference' => 'ERP-099',
        ]);

        $this->expectException(QueryException::class);

        DB::table('gps_instalaciones')->insert([
            'empresa_id' => $this->vehiculo->empresa_id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => 'LEGACY-DEVICE-002',
            'fecha_vencimiento' => '2027-12-31',
            'precio_renovacion' => 150,
            'status' => 'installed',
            'es_activa' => true,
            'legacy_reference' => 'ERP-101',
        ]);
    }

    public function test_alignment_migration_accepts_a_legacy_table_with_only_an_imei_unique_constraint(): void
    {
        $device = GpsDevice::create([
            'empresa_id' => $this->vehiculo->empresa_id,
            'imei' => 'LEGACY-IMEI-ONLY',
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
        ]);

        $this->createLegacyInstallationTable(false);

        DB::table('gps_instalaciones')->insert([
            'empresa_id' => $this->vehiculo->empresa_id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => $device->imei,
            'fecha_vencimiento' => '2026-12-31',
            'precio_renovacion' => 150,
            'status' => 'installed',
            'es_activa' => true,
            'legacy_reference' => 'ERP-IMEI-ONLY',
        ]);

        $migration = require database_path('migrations/2026_08_15_010100_align_gps_installations_with_devices.php');
        $migration->up();

        DB::table('gps_instalaciones')->insert([
            'empresa_id' => $this->vehiculo->empresa_id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => $device->imei,
            'fecha_vencimiento' => '2025-12-31',
            'precio_renovacion' => 150,
            'status' => 'removed',
            'es_activa' => false,
            'legacy_reference' => 'ERP-IMEI-HISTORY',
        ]);

        $this->assertDatabaseHas('gps_instalaciones', [
            'legacy_reference' => 'ERP-IMEI-HISTORY',
        ]);
    }

    private function makeInstallation(string $imei, string $status, bool $isActive, string $expiry): GpsInstallation
    {
        $device = GpsDevice::create([
            'empresa_id' => $this->vehiculo->empresa_id,
            'imei' => $imei,
            'device_type' => 'hardware_gps',
            'status' => 'inactive',
        ]);

        return GpsInstallation::create([
            'empresa_id' => $this->vehiculo->empresa_id,
            'vehiculo_id' => $this->vehiculo->id,
            'gps_device_id' => $device->id,
            'imei' => $imei,
            'fecha_vencimiento' => $expiry,
            'precio_renovacion' => 120,
            'status' => $status,
            'es_activa' => $isActive,
        ]);
    }

    private function paymentUser(): User
    {
        $user = User::create([
            'empresa_id' => $this->vehiculo->empresa_id,
            'name' => 'Usuario Cobranza',
            'email' => 'cobranza-pagos@example.test',
            'estado' => 'activo',
            'password' => Hash::make('password'),
        ]);

        $user->assignRole('Cobranza');

        return $user;
    }

    private function createBillingTables(): void
    {
        if (! Schema::hasTable('pagos')) {
            Schema::create('pagos', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('empresa_id');
                $table->unsignedBigInteger('vehiculo_id');
                $table->unsignedBigInteger('cliente_id');
                $table->string('tipo_pago');
                $table->decimal('monto', 10, 2);
                $table->string('banco');
                $table->string('metodo_pago');
                $table->string('numero_operacion')->nullable();
                $table->date('mes_cobertura')->nullable();
                $table->text('observacion')->nullable();
                $table->date('fecha_pago');
                $table->string('estado_registro');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('renovaciones')) {
            Schema::create('renovaciones', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('empresa_id');
                $table->unsignedBigInteger('vehiculo_id');
                $table->unsignedBigInteger('pago_id');
                $table->date('fecha_anterior');
                $table->date('fecha_nueva');
                $table->unsignedSmallInteger('periodo_meses');
                $table->decimal('monto_base', 10, 2);
                $table->decimal('monto_videovigilancia', 10, 2);
                $table->decimal('descuento', 10, 2);
                $table->decimal('cortesia', 10, 2);
                $table->decimal('monto_final', 10, 2);
                $table->text('observacion')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('ip_registro')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('videovigilancias')) {
            Schema::create('videovigilancias', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vehiculo_id');
                $table->decimal('costo_adicional_mensual', 10, 2)->default(0);
            });
        }
    }

    private function createLegacyInstallationTable(bool $withVehicleUnique = true): void
    {
        Schema::drop('gps_instalaciones');

        $vehicleUnique = $withVehicleUnique ? ', UNIQUE (vehiculo_id)' : '';

        DB::statement(<<<SQL
            CREATE TABLE gps_instalaciones (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                empresa_id INTEGER NOT NULL,
                vehiculo_id INTEGER NOT NULL,
                gps_device_id INTEGER NULL,
                imei VARCHAR(30) NOT NULL,
                fecha_vencimiento DATE NOT NULL,
                precio_renovacion NUMERIC NOT NULL DEFAULT 0,
                status VARCHAR(20) NOT NULL DEFAULT 'installed',
                es_activa TINYINT NOT NULL DEFAULT 1,
                removed_at DATETIME NULL,
                legacy_reference VARCHAR(30) NULL,
                active_vehicle_id INTEGER GENERATED ALWAYS AS (CASE WHEN es_activa = 1 AND status = 'installed' THEN vehiculo_id ELSE NULL END) VIRTUAL,
                active_device_id INTEGER GENERATED ALWAYS AS (CASE WHEN es_activa = 1 AND status = 'installed' THEN gps_device_id ELSE NULL END) VIRTUAL,
                UNIQUE (imei){$vehicleUnique}
            )
            SQL);

        DB::statement('CREATE INDEX gps_instalaciones_legacy_reference_index ON gps_instalaciones (legacy_reference)');
        DB::statement('CREATE INDEX gps_instalaciones_active_vehicle_unique ON gps_instalaciones (active_vehicle_id)');
        DB::statement('CREATE INDEX gps_instalaciones_active_device_unique ON gps_instalaciones (active_device_id)');
    }

    private function indexIsUnique(string $name, bool $unique): bool
    {
        $index = collect(Schema::getIndexes('gps_instalaciones'))
            ->firstWhere('name', $name);

        return $index !== null && $index['unique'] === $unique;
    }

    /**
     * @return array<int, string>
     */
    private function indexColumns(string $name): array
    {
        return collect(Schema::getIndexes('gps_instalaciones'))
            ->firstWhere('name', $name)['columns'];
    }
}
