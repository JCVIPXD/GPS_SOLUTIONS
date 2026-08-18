<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('clientes')) {
            Schema::create('clientes', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->string('tipo_documento', 20);
                $table->string('numero_documento', 20);
                $table->string('razon_social', 160);
                $table->string('nombre_comercial', 160)->nullable();
                $table->string('direccion', 200)->nullable();
                $table->string('telefono', 30)->nullable();
                $table->string('correo', 120)->nullable();
                $table->string('contacto_pagos', 120)->nullable();
                $table->string('estado', 30)->default('activo');
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['empresa_id', 'numero_documento']);
                $table->index(['empresa_id', 'estado']);
            });
        }

        if (! Schema::hasTable('vehiculos')) {
            Schema::create('vehiculos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->foreignId('cliente_id')->nullable()->constrained('clientes')->nullOnDelete();
                $table->string('placa', 15);
                $table->string('marca', 80)->default('Sin especificar');
                $table->string('modelo', 80)->default('Sin especificar');
                $table->unsignedSmallInteger('anio')->nullable();
                $table->string('color', 40)->nullable();
                $table->string('vin', 40)->nullable();
                $table->string('motor', 40)->nullable();
                $table->string('estado_servicio', 30)->default('activo');
                $table->boolean('tiene_videovigilancia')->default(false);
                $table->softDeletes();
                $table->timestamps();

                $table->unique(['empresa_id', 'placa']);
                $table->index(['empresa_id', 'estado_servicio']);
            });
        }

        if (! Schema::hasTable('gps_instalaciones')) {
            Schema::create('gps_instalaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
                $table->foreignId('gps_device_id')->nullable()->constrained('gps_devices')->nullOnDelete();
                $table->string('imei', 30);
                $table->string('sim', 30)->nullable();
                $table->string('operador', 30)->nullable();
                $table->string('tecnologia', 20)->nullable();
                $table->date('fecha_instalacion')->nullable();
                $table->string('tipo_vigencia', 20)->default('personalizado');
                $table->unsignedSmallInteger('periodo_meses')->nullable();
                $table->date('fecha_vencimiento');
                $table->decimal('precio_instalacion', 10, 2)->nullable();
                $table->decimal('precio_renovacion', 10, 2)->default(0);
                $table->decimal('monto_mensual', 10, 2)->nullable();
                $table->decimal('monto_anual', 10, 2)->nullable();
                $table->decimal('descuento', 10, 2)->default(0);
                $table->decimal('cortesia', 10, 2)->default(0);
                $table->string('tipo_contrato', 30)->default('servicio_gps');
                $table->text('observaciones_comerciales')->nullable();
                $table->string('status', 20)->default('installed');
                $table->boolean('es_activa')->default(true);
                $table->timestamp('removed_at')->nullable();
                $table->unsignedBigInteger('active_vehicle_id')->nullable()->virtualAs(
                    "CASE WHEN es_activa = 1 AND status = 'installed' THEN vehiculo_id ELSE NULL END"
                );
                $table->unsignedBigInteger('active_device_id')->nullable()->virtualAs(
                    "CASE WHEN es_activa = 1 AND status = 'installed' THEN gps_device_id ELSE NULL END"
                );
                $table->timestamps();

                $table->index('imei');
                $table->index('fecha_vencimiento');
                $table->unique('active_vehicle_id', 'gps_instalaciones_active_vehicle_unique');
                $table->unique('active_device_id', 'gps_instalaciones_active_device_unique');
            });
        }
    }

    public function down(): void
    {
        // Las tablas ERP pueden provenir de una importación previa y este
        // módulo no debe eliminar datos de negocio al revertirse.
    }
};
