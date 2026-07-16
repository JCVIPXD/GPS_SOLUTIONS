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
        Schema::create('geofences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('empresa_id')->constrained('empresas')->cascadeOnDelete();

            $table->string('name');
            $table->text('description')->nullable();

            // Array de [lat, lng] para perímetros; ignorado si es círculo.
            $table->json('polygon')->nullable();
            $table->string('geofence_type', 10)->default('polygon'); // polygon, circle
            $table->unsignedInteger('radius_meters')->nullable();
            $table->decimal('center_lat', 10, 8)->nullable();
            $table->decimal('center_lng', 11, 8)->nullable();

            $table->string('status', 20)->default('active'); // active, inactive

            $table->timestamps();

            $table->index(['empresa_id', 'status']);
            $table->index('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('geofences');
    }
};
