<?php

namespace Tests\Unit\Services;

use App\Models\Empresa;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Services\GpsAnalysisService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class GpsAnalysisServiceTest extends TestCase
{
    use RefreshDatabase;

    private GpsAnalysisService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GpsAnalysisService;
    }

    /**
     * Crea un GpsPoint no persistido, útil para probar los métodos de
     * cálculo puro sin necesidad de tocar la base de datos.
     */
    private function point(float $lat, float $lng, ?float $speed, Carbon $timestamp, ?float $heading = null, ?int $id = null): GpsPoint
    {
        $point = new GpsPoint([
            'latitude' => $lat,
            'longitude' => $lng,
            'speed' => $speed,
            'heading' => $heading,
            'timestamp' => $timestamp,
        ]);

        $point->id = $id;

        return $point;
    }

    public function test_calculate_distance_haversine(): void
    {
        $pointA = $this->point(-12.0464, -77.0428, null, now());
        $pointB = $this->point(-12.1234, -77.1234, null, now()->addMinutes(15));

        $distance = $this->service->calculateDistance([$pointA, $pointB]);

        $this->assertGreaterThan(10, $distance);
        $this->assertLessThan(15, $distance);
    }

    public function test_calculate_distance_filters_teletransport(): void
    {
        $start = now();

        $pointA = $this->point(-12.0464, -77.0428, null, $start);
        $pointB = $this->point(-12.0470, -77.0430, null, $start->copy()->addSeconds(30)); // ~70 m
        $pointC = $this->point(40.7128, -74.0060, null, $start->copy()->addSeconds(60)); // Nueva York: salto imposible

        $distance = $this->service->calculateDistance([$pointA, $pointB, $pointC]);

        // Solo debe contarse el tramo A->B; el salto teletransportado a NYC se descarta.
        $this->assertLessThan(1, $distance);
    }

    public function test_detect_stops_clusters_nearby_points(): void
    {
        $start = now();

        $points = [
            $this->point(-12.0464, -77.0428, 0, $start),
            $this->point(-12.04641, -77.04281, 0, $start->copy()->addSeconds(30)),
            $this->point(-12.04642, -77.04282, 0, $start->copy()->addSeconds(90)),
            $this->point(-12.0600, -77.0600, 40, $start->copy()->addSeconds(150)),
        ];

        $stops = $this->service->detectStops($points);

        $this->assertCount(1, $stops);
        $this->assertGreaterThanOrEqual(60, $stops[0]['duration_seconds']);
    }

    public function test_detect_anomalies_speeding(): void
    {
        $start = now();

        $points = [
            $this->point(-12.0464, -77.0428, 40, $start),
            $this->point(-12.0500, -77.0500, 95, $start->copy()->addSeconds(30)),
        ];

        $anomalies = $this->service->detectAnomalies($points);

        $speedingAnomalies = array_filter($anomalies, fn (array $anomaly) => $anomaly['type'] === 'speeding');

        $this->assertNotEmpty($speedingAnomalies);
    }

    public function test_detect_anomalies_harsh_braking(): void
    {
        $start = now();

        $points = [
            $this->point(-12.0464, -77.0428, 70, $start),
            $this->point(-12.0470, -77.0430, 40, $start->copy()->addSeconds(3)),
        ];

        $anomalies = $this->service->detectAnomalies($points);

        $harshBraking = array_filter($anomalies, fn (array $anomaly) => $anomaly['type'] === 'harsh_braking');

        $this->assertNotEmpty($harshBraking);
    }

    public function test_analyze_batch_persists_analysis_with_computed_metrics(): void
    {
        $empresa = Empresa::create(['razon_social' => 'Analysis Test', 'ruc' => '20444555666', 'estado' => 'activo']);

        $device = GpsDevice::create([
            'empresa_id' => $empresa->id,
            'imei' => 'IMEI-ANALYSIS-0001',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $session = GpsSession::create([
            'empresa_id' => $empresa->id,
            'device_id' => $device->id,
            'vehicle_id' => 'VEH-1',
            'started_at' => now(),
            'status' => 'active',
        ]);

        $start = now();

        $batch = GpsBatch::create([
            'empresa_id' => $empresa->id,
            'session_id' => $session->id,
            'total_points' => 2,
            'status' => 'processing',
        ]);

        GpsPoint::create([
            'empresa_id' => $empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'batch_id' => $batch->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'speed' => 40,
            'timestamp' => $start,
        ]);

        GpsPoint::create([
            'empresa_id' => $empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'batch_id' => $batch->id,
            'latitude' => -12.1234,
            'longitude' => -77.1234,
            'speed' => 45,
            'timestamp' => $start->copy()->addMinutes(15),
        ]);

        $analysis = $this->service->analyzeBatch($batch);

        $this->assertDatabaseHas('gps_analyses', ['id' => $analysis->id, 'batch_id' => $batch->id]);
        $this->assertGreaterThan(0, (float) $analysis->distance_km);
        $this->assertSame('VEH-1', $analysis->vehicle_id);
    }

    public function test_analyze_batch_with_less_than_two_points_returns_empty_analysis(): void
    {
        $empresa = Empresa::create(['razon_social' => 'Analysis Empty Test', 'ruc' => '20777888999', 'estado' => 'activo']);

        $device = GpsDevice::create([
            'empresa_id' => $empresa->id,
            'imei' => 'IMEI-ANALYSIS-0002',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $session = GpsSession::create([
            'empresa_id' => $empresa->id,
            'device_id' => $device->id,
            'started_at' => now(),
            'status' => 'active',
        ]);

        $batch = GpsBatch::create([
            'empresa_id' => $empresa->id,
            'session_id' => $session->id,
            'total_points' => 0,
            'status' => 'processing',
        ]);

        $analysis = $this->service->analyzeBatch($batch);

        $this->assertSame('0.0000', (string) $analysis->distance_km);
        $this->assertSame(0, $analysis->stops_count);
    }
}
