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
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->nullable()->constrained('empresas')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('tabla')->nullable();
            $table->string('accion'); // created, updated, deleted, login, logout, custom
            $table->unsignedBigInteger('registro_id')->nullable();
            $table->string('campo')->nullable();
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();
            $table->string('observacion')->nullable();
            $table->string('ip', 45)->nullable();
            // Logs inmutables: solo created_at, sin updated_at ni soft deletes (doc §13).
            $table->timestamp('created_at')->nullable()->useCurrent();

            $table->index('tabla');
            $table->index('accion');
            $table->index('registro_id');
            $table->index('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
