<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Collection;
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

        $this->dropLegacyUniqueIndexes();

        $this->ensureIndex(['empresa_id', 'es_activa'], 'gps_instalaciones_empresa_active_index');
        $this->ensureIndex(['vehiculo_id', 'es_activa'], 'gps_instalaciones_vehicle_active_index');
        $this->ensureIndex(['gps_device_id', 'es_activa'], 'gps_instalaciones_device_active_index');
        $this->ensureUniqueIndex('active_vehicle_id', 'gps_instalaciones_active_vehicle_unique');
        $this->ensureUniqueIndex('active_device_id', 'gps_instalaciones_active_device_unique');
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

    private function dropLegacyUniqueIndexes(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSqliteTableWithoutLegacyUniqueConstraints();

            return;
        }

        $legacyIndexes = collect(Schema::getIndexes('gps_instalaciones'))
            ->filter(fn (array $index): bool => ($index['unique'] ?? false) === true)
            ->filter(fn (array $index): bool => $this->isLegacyUniqueIndex($index));

        foreach ($legacyIndexes as $index) {
            Schema::table('gps_instalaciones', fn (Blueprint $table) => $table->dropUnique($index['name']));
        }
    }

    private function rebuildSqliteTableWithoutLegacyUniqueConstraints(): void
    {
        $tableSql = DB::table('sqlite_master')
            ->where('type', 'table')
            ->where('name', 'gps_instalaciones')
            ->value('sql');

        if ($tableSql === null) {
            throw new RuntimeException('No se encontró la definición SQLite de gps_instalaciones.');
        }

        $legacyIndexes = $this->sqliteIndexes()
            ->filter(fn (array $index): bool => (bool) ($index['unique'] ?? false))
            ->filter(fn (array $index): bool => $this->isLegacyUniqueIndex($index));

        if ($legacyIndexes->isEmpty()) {
            return;
        }

        $tableConstraintIndexes = $legacyIndexes
            ->filter(fn (array $index): bool => ($index['origin'] ?? null) === 'u');

        if ($tableConstraintIndexes->isEmpty()) {
            foreach ($legacyIndexes as $index) {
                DB::statement('DROP INDEX '.$this->quoteSqliteIdentifier($index['name']));
            }

            return;
        }

        $temporaryTable = 'gps_instalaciones_legacy_rebuild';

        if (Schema::hasTable($temporaryTable)) {
            throw new RuntimeException("La tabla temporal {$temporaryTable} ya existe.");
        }

        $createTableSql = $this->replaceSqliteTableName(
            $this->withoutLegacySqliteUniqueConstraints(
                $tableSql,
                $tableConstraintIndexes->flatMap(fn (array $index): array => $index['columns'])->all(),
            ),
            $temporaryTable,
        );

        $schemaObjects = DB::select(
            "SELECT name, sql FROM sqlite_master WHERE tbl_name = 'gps_instalaciones' AND type IN ('index', 'trigger') AND sql IS NOT NULL",
        );
        $legacyIndexNames = $legacyIndexes->pluck('name')->all();
        $schemaObjects = collect($schemaObjects)
            ->reject(fn (object $object): bool => in_array($object->name, $legacyIndexNames, true));

        $columns = collect(DB::select("PRAGMA table_xinfo('gps_instalaciones')"))
            ->filter(fn (object $column): bool => (int) $column->hidden === 0)
            ->pluck('name')
            ->all();

        if ($columns === []) {
            throw new RuntimeException('No se encontraron columnas transferibles de gps_instalaciones.');
        }

        $columnList = implode(', ', array_map($this->quoteSqliteIdentifier(...), $columns));
        $sourceTable = $this->quoteSqliteIdentifier('gps_instalaciones');
        $temporaryTableName = $this->quoteSqliteIdentifier($temporaryTable);
        $foreignKeys = DB::selectOne('PRAGMA foreign_keys');
        $foreignKeysEnabled = (int) $foreignKeys->foreign_keys === 1;

        DB::statement('PRAGMA foreign_keys = OFF');

        try {
            DB::statement($createTableSql);
            DB::statement("INSERT INTO {$temporaryTableName} ({$columnList}) SELECT {$columnList} FROM {$sourceTable}");
            DB::statement("DROP TABLE {$sourceTable}");
            DB::statement("ALTER TABLE {$temporaryTableName} RENAME TO {$sourceTable}");

            foreach ($schemaObjects as $object) {
                DB::statement($object->sql);
            }
        } finally {
            DB::statement('PRAGMA foreign_keys = '.($foreignKeysEnabled ? 'ON' : 'OFF'));
        }
    }

    private function ensureIndex(array $columns, string $name): void
    {
        if ($this->hasIndex($columns)) {
            return;
        }

        Schema::table('gps_instalaciones', fn (Blueprint $table) => $table->index($columns, $name));
    }

    private function ensureUniqueIndex(string $column, string $name): void
    {
        $indexes = collect(Schema::getIndexes('gps_instalaciones'))
            ->filter(fn (array $index): bool => $this->hasColumns($index, [$column]));

        if ($indexes->contains(fn (array $index): bool => ($index['unique'] ?? false) === true)) {
            return;
        }

        foreach ($indexes as $index) {
            Schema::table('gps_instalaciones', fn (Blueprint $table) => $table->dropIndex($index['name']));
        }

        Schema::table('gps_instalaciones', fn (Blueprint $table) => $table->unique($column, $name));
    }

    private function hasIndex(array $columns): bool
    {
        return collect(Schema::getIndexes('gps_instalaciones'))
            ->contains(fn (array $index): bool => $this->hasColumns($index, $columns));
    }

    private function isLegacyUniqueIndex(array $index): bool
    {
        return in_array(
            collect($index['columns'] ?? [])->sort()->values()->all(),
            [['imei'], ['vehiculo_id']],
            true,
        );
    }

    private function hasColumns(array $index, array $columns): bool
    {
        return collect($index['columns'] ?? [])->sort()->values()->all()
            === collect($columns)->sort()->values()->all();
    }

    private function sqliteIndexes(): Collection
    {
        return collect(DB::select("PRAGMA index_list('gps_instalaciones')"))
            ->map(function (object $index): array {
                $index->columns = collect(DB::select("PRAGMA index_info('{$index->name}')"))
                    ->pluck('name')
                    ->all();

                return (array) $index;
            });
    }

    private function withoutLegacySqliteUniqueConstraints(string $tableSql, array $columns): string
    {
        $sql = $tableSql;

        foreach ($columns as $column) {
            $quotedColumn = '(?:"'.$column.'"|\['.$column.'\]|`'.$column.'`|'.$column.')';
            $constraintName = '(?:CONSTRAINT\s+(?:"[^"]+"|\[[^\]]+\]|`[^`]+`|\w+)\s+)?';
            $pattern = '/,\s*'.$constraintName.'UNIQUE\s*\(\s*'.$quotedColumn.'\s*\)/i';

            $sql = preg_replace($pattern, '', $sql, -1, $replacements);

            if ($replacements !== 1) {
                throw new RuntimeException("No se pudo eliminar el UNIQUE heredado de {$column} en SQLite.");
            }
        }

        return $sql;
    }

    private function replaceSqliteTableName(string $tableSql, string $temporaryTable): string
    {
        $sourceName = '(?:"gps_instalaciones"|\[gps_instalaciones\]|`gps_instalaciones`|gps_instalaciones)';
        $pattern = '/^(\s*CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?)'.$sourceName.'/i';
        $sql = preg_replace($pattern, '$1'.$this->quoteSqliteIdentifier($temporaryTable), $tableSql, 1, $replacements);

        if ($replacements !== 1) {
            throw new RuntimeException('No se pudo renombrar la tabla SQLite durante la reconstrucción.');
        }

        return $sql;
    }

    private function quoteSqliteIdentifier(string $identifier): string
    {
        return '"'.str_replace('"', '""', $identifier).'"';
    }
};
