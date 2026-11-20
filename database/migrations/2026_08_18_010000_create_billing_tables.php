<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pagos')) {
            Schema::create('pagos', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
                $table->foreignId('cliente_id')->constrained('clientes')->restrictOnDelete();
                $table->string('tipo_pago', 20);
                $table->decimal('monto', 10, 2);
                $table->string('banco', 80);
                $table->string('metodo_pago', 80);
                $table->string('numero_operacion', 120)->nullable();
                $table->date('mes_cobertura')->nullable();
                $table->text('observacion')->nullable();
                $table->date('fecha_pago');
                $table->string('estado_registro', 20)->default('registrado');
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['empresa_id', 'fecha_pago']);
                $table->index(['vehiculo_id', 'fecha_pago']);
            });
        }

        if (! Schema::hasTable('renovaciones')) {
            Schema::create('renovaciones', function (Blueprint $table) {
                $table->id();
                $table->foreignId('empresa_id')->constrained('empresas')->restrictOnDelete();
                $table->foreignId('vehiculo_id')->constrained('vehiculos')->restrictOnDelete();
                $table->foreignId('pago_id')->constrained('pagos')->restrictOnDelete();
                $table->date('fecha_anterior');
                $table->date('fecha_nueva');
                $table->unsignedSmallInteger('periodo_meses');
                $table->decimal('monto_base', 10, 2)->default(0);
                $table->decimal('monto_videovigilancia', 10, 2)->default(0);
                $table->decimal('descuento', 10, 2)->default(0);
                $table->decimal('cortesia', 10, 2)->default(0);
                $table->decimal('monto_final', 10, 2);
                $table->text('observacion')->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->ipAddress('ip_registro')->nullable();
                $table->timestamps();
                $table->index(['empresa_id', 'fecha_nueva']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('renovaciones');
        Schema::dropIfExists('pagos');
    }
};
