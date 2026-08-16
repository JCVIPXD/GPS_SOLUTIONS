<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('gps_instalaciones')) {
            return;
        }

        Schema::table('gps_instalaciones', function (Blueprint $table) {
            if (! Schema::hasColumn('gps_instalaciones', 'gps_device_id')) {
                $table->foreignId('gps_device_id')->nullable()->after('vehiculo_id')
                    ->constrained('gps_devices')->nullOnDelete();
            }

            if (! Schema::hasColumn('gps_instalaciones', 'status')) {
                $table->string('status', 20)->default('installed')->after('observaciones_comerciales');
            }

            if (! Schema::hasColumn('gps_instalaciones', 'removed_at')) {
                $table->timestamp('removed_at')->nullable()->after('es_activa');
            }

            if (! Schema::hasColumn('gps_instalaciones', 'active_vehicle_id')) {
                $table->unsignedBigInteger('active_vehicle_id')->nullable()->virtualAs(
                    "CASE WHEN es_activa = 1 AND status = 'installed' THEN vehiculo_id ELSE NULL END"
                );
            }

            if (! Schema::hasColumn('gps_instalaciones', 'active_device_id')) {
                $table->unsignedBigInteger('active_device_id')->nullable()->virtualAs(
                    "CASE WHEN es_activa = 1 AND status = 'installed' THEN gps_device_id ELSE NULL END"
                );
            }
        });

        $this->backfillActiveInstallations();

        $uniqueIndexes = collect(Schema::getIndexes('gps_instalaciones'))
            ->filter(fn (array $index): bool => ($index['unique'] ?? false) === true)
            ->filter(function (array $index): bool {
                $columns = collect($index['columns'] ?? [])->sort()->values()->all();

                return in_array($columns, [['imei'], ['vehiculo_id']], true);
            });

        foreach ($uniqueIndexes as $index) {
            Schema::table('gps_instalaciones', fn (Blueprint $table) => $table->dropUnique($index['name']));
        }

        $existingIndexColumns = collect(Schema::getIndexes('gps_instalaciones'))
            ->map(fn (array $index) => collect($index['columns'] ?? [])->sort()->values()->all())
            ->all();

        $hasIndex = fn (array $columns): bool => in_array(
            collect($columns)->sort()->values()->all(),
            $existingIndexColumns,
            true,
        );

        Schema::table('gps_instalaciones', function (Blueprint $table) use ($hasIndex) {
            if (! $hasIndex(['empresa_id', 'es_activa'])) {
                $table->index(['empresa_id', 'es_activa'], 'gps_instalaciones_empresa_active_index');
            }

            if (! $hasIndex(['vehiculo_id', 'es_activa'])) {
                $table->index(['vehiculo_id', 'es_activa'], 'gps_instalaciones_vehicle_active_index');
            }

            if (! $hasIndex(['gps_device_id', 'es_activa'])) {
                $table->index(['gps_device_id', 'es_activa'], 'gps_instalaciones_device_active_index');
            }

            if (! $hasIndex(['active_vehicle_id'])) {
                $table->unique('active_vehicle_id', 'gps_instalaciones_active_vehicle_unique');
            }

            if (! $hasIndex(['active_device_id'])) {
                $table->unique('active_device_id', 'gps_instalaciones_active_device_unique');
            }
        });
    }

    public function down(): void
    {
        // No se restauran índices únicos: hacerlo podría destruir el historial
        // creado después de habilitar reemplazos de equipos.
    }

    private function backfillActiveInstallations(): void
    {
        $installations = DB::table('gps_instalaciones')
            ->where('es_activa', true)
            ->whereNull('gps_device_id')
            ->orderBy('id')
            ->get(['id', 'empresa_id', 'imei']);

        foreach ($installations as $installation) {
            $deviceId = DB::table('gps_devices')
                ->where('empresa_id', $installation->empresa_id)
                ->where('imei', $installation->imei)
                ->value('id');

            if ($deviceId === null) {
                $deviceId = DB::table('gps_devices')->insertGetId([
                    'empresa_id' => $installation->empresa_id,
                    'imei' => $installation->imei,
                    'device_type' => 'hardware_gps',
                    'status' => 'inactive',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('gps_instalaciones')
                ->where('id', $installation->id)
                ->update(['gps_device_id' => $deviceId]);
        }

        if (DB::table('gps_instalaciones')
            ->where('es_activa', true)
            ->whereNull('gps_device_id')
            ->exists()) {
            throw new RuntimeException('No se pudieron asociar todos los GPS activos heredados.');
        }
    }
};
