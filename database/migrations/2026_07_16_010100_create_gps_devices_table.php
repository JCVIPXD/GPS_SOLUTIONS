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
        Schema::create('gps_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            $table->string('imei', 20);
            $table->string('device_type', 30)->default('simulator'); // mobile, hardware_gps, mqtt, simulator
            $table->string('status', 20)->default('inactive'); // active, inactive, offline
            $table->unsignedTinyInteger('battery_level')->nullable(); // 0-100
            $table->timestamp('last_ping_at')->nullable();
            $table->json('metadata')->nullable();

            $table->timestamps();

            $table->index(['empresa_id', 'status']);
            $table->unique(['empresa_id', 'imei']);
            $table->index('imei');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('gps_devices');
    }
};
