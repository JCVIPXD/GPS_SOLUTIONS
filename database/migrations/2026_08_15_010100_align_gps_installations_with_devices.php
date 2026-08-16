<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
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
        });

        $indexNames = collect(Schema::getIndexes('gps_instalaciones'))
            ->pluck('name')
            ->all();

        foreach (['uk_gps_instalaciones_vehiculo', 'uk_gps_instalaciones_imei'] as $indexName) {
            if (in_array($indexName, $indexNames, true)) {
                Schema::table('gps_instalaciones', fn (Blueprint $table) => $table->dropUnique($indexName));
            }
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
        });
    }

    public function down(): void
    {
        // No se restauran índices únicos: hacerlo podría destruir el historial
        // creado después de habilitar reemplazos de equipos.
    }
};
