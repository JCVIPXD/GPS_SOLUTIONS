<?php

namespace Tests\Feature;

use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsSession;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GpsSimulateFlowCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_runs_the_full_simulated_gps_flow_and_reports_results(): void
    {
        $this->artisan('gps:simulate-flow', [
            '--empresa' => 'testing-suite',
            '--points' => 20,
            '--pattern' => 'highway',
        ])->assertExitCode(0);

        $device = GpsDevice::query()->where('device_type', 'simulator')->first();
        $this->assertNotNull($device);

        $session = GpsSession::query()->where('device_id', $device->id)->first();
        $this->assertNotNull($session);
        $this->assertSame('TEST-VEHICLE-001', $session->vehicle_id);

        $batch = GpsBatch::query()->where('session_id', $session->id)->first();
        $this->assertNotNull($batch);
        $this->assertSame('completed', $batch->status);

        $analysis = GpsAnalysis::query()->where('batch_id', $batch->id)->first();
        $this->assertNotNull($analysis);
        $this->assertGreaterThan(0, (float) $analysis->distance_km);

        // El job de análisis se ejecuta síncronamente dentro del comando
        // (ver GpsSimulateFlowCommand::runAnalysis()); no debe quedar ningún
        // AnalyzeGpsRoute pendiente en la cola real para evitar que un
        // worker lo reprocese y duplique el análisis.
        $this->assertDatabaseCount('jobs', 0);
    }

    public function test_it_fails_with_a_clear_error_when_points_option_is_invalid(): void
    {
        $this->artisan('gps:simulate-flow', ['--points' => 0])
            ->expectsOutputToContain('El valor de --points debe ser un entero positivo')
            ->assertExitCode(1);

        $this->assertDatabaseCount('gps_devices', 0);
    }
}
