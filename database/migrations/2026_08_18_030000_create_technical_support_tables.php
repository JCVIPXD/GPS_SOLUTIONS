<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained()->restrictOnDelete();
            $table->string('tipo', 80);
            $table->text('descripcion');
            $table->string('estado', 30)->default('abierta');
            $table->string('tecnico', 120)->nullable();
            $table->date('fecha_reporte');
            $table->date('fecha_solucion')->nullable();
            $table->text('solucion')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['empresa_id', 'vehiculo_id', 'estado']);
        });
        Schema::create('mantenimientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained()->restrictOnDelete();
            $table->string('tipo', 80);
            $table->text('descripcion');
            $table->string('estado', 30)->default('programado');
            $table->string('tecnico', 120)->nullable();
            $table->date('fecha_programada');
            $table->date('fecha_realizada')->nullable();
            $table->text('resultado')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['empresa_id', 'vehiculo_id', 'estado']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mantenimientos');
        Schema::dropIfExists('incidencias');
    }
};
