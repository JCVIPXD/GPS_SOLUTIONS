<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tablas del dominio GPS cuya FK hacia `empresa_id` se corrige de
     * `cascadeOnDelete` a `restrictOnDelete`.
     *
     * `Empresa` usa SoftDeletes, así que un `delete()` normal jamás dispara
     * un DELETE físico y por lo tanto `cascadeOnDelete()`/`restrictOnDelete()`
     * nunca se ejecutan en el uso diario. Estas constraints solo importan si
     * alguna vez se hace `forceDelete()` sobre una empresa. En ese escenario
     * queremos bloquear el borrado físico mientras existan datos GPS activos
     * (en vez de arrastrarlos en cascada y perder el historial de auditoría),
     * así que se usa `restrictOnDelete()` de forma explícita.
     *
     * `gps_points` ya usaba `restrictOnDelete()` desde su creación y no se
     * modifica en esta migración.
     */
    private const TABLES = [
        'gps_devices',
        'gps_sessions',
        'gps_batches',
        'gps_analyses',
        'gps_alerts',
        'geofences',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['empresa_id']);
                $table->foreign('empresa_id')->references('id')->on('empresas')->restrictOnDelete();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::TABLES as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->dropForeign(['empresa_id']);
                $table->foreign('empresa_id')->references('id')->on('empresas')->cascadeOnDelete();
            });
        }
    }
};
