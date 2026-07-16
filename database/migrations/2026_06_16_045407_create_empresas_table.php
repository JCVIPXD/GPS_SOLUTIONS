<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // La tabla `empresas` esta definida canonicamente en
        // database/erp_gps_base_mysql8.sql (modulo de negocio ya existente).
        // Esta migracion replica EXACTAMENTE ese esquema y solo la crea si aun
        // no existe, para que `php artisan migrate` sea autosuficiente en
        // instalaciones limpias (users.empresa_id y audit_logs.empresa_id
        // dependen de esta tabla) sin destruir los datos ya cargados.
        if (Schema::hasTable('empresas')) {
            return;
        }

        Schema::create('empresas', function (Blueprint $table) {
            $table->id();
            $table->string('razon_social', 160);
            $table->string('nombre_comercial', 160)->nullable();
            $table->char('ruc', 11)->unique('uk_empresas_ruc');
            $table->string('telefono', 30)->nullable();
            $table->string('correo', 120)->nullable();
            $table->string('direccion', 200)->nullable();
            $table->string('estado', 30)->default('activo');
            $table->timestamps();
            $table->softDeletes();

            $table->index('estado', 'idx_empresas_estado');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No se elimina automaticamente: `empresas` es una tabla de negocio con
        // datos productivos y otras tablas dependen de ella. Si realmente se
        // necesita revertir, eliminar manualmente respetando las FKs.
    }
};
