<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('congelamientos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained()->restrictOnDelete();
            $table->foreignId('vehiculo_id')->constrained()->restrictOnDelete();
            $table->date('fecha_inicio');
            $table->date('fecha_fin')->nullable();
            $table->unsignedInteger('dias_congelados')->nullable();
            $table->string('motivo', 160);
            $table->text('observacion')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->index(['empresa_id', 'vehiculo_id', 'fecha_fin']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('congelamientos');
    }
};
