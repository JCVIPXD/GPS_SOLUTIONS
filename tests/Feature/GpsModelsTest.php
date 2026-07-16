<?php

namespace Tests\Feature;

use App\Models\Empresa;
use App\Models\Geofence;
use App\Models\GpsAlert;
use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GpsModelsTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa GPS Test',
            'ruc' => '20123456789',
            'estado' => 'activo',
        ]);
    }

    private function makeDevice(): GpsDevice
    {
        return GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-0001',
            'device_type' => 'simulator',
            'status' => 'active',
            'battery_level' => 90,
        ]);
    }

    private function makeSession(GpsDevice $device): GpsSession
    {
        return GpsSession::create([
            'empresa_id' => $this->empresa->id,
            'device_id' => $device->id,
            'vehicle_id' => 'VEH-1',
            'started_at' => now(),
            'status' => 'active',
        ]);
    }

    public function test_gps_device_can_be_created_and_belongs_to_empresa(): void
    {
        $device = $this->makeDevice();

        $this->assertDatabaseHas('gps_devices', ['imei' => 'IMEI-0001']);
        $this->assertTrue($device->empresa->is($this->empresa));
        $this->assertTrue(GpsDevice::active()->byEmpresa($this->empresa->id)->exists());
    }

    public function test_gps_device_imei_must_be_unique_per_empresa(): void
    {
        $this->makeDevice();

        $this->expectException(QueryException::class);

        GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-0001', // duplicado para la misma empresa
            'device_type' => 'simulator',
            'status' => 'active',
        ]);
    }

    public function test_gps_session_belongs_to_device_and_device_has_many_sessions(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $this->assertTrue($session->device->is($device));
        $this->assertTrue($device->sessions->contains($session));
    }

    public function test_gps_point_relations_and_haversine_distance(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $pointA = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'speed' => 40,
            'accuracy' => 8,
            'timestamp' => now(),
        ]);

        $pointB = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.1234,
            'longitude' => -77.1234,
            'speed' => 45,
            'accuracy' => 8,
            'timestamp' => now()->addMinutes(15),
        ]);

        $this->assertTrue($pointA->session->is($session));
        $this->assertTrue($pointA->device->is($device));
        $this->assertCount(2, $session->points);

        $distance = $pointA->distanceTo($pointB);
        $this->assertGreaterThan(10, $distance);
        $this->assertLessThan(15, $distance);
    }

    public function test_gps_batch_and_analysis_relationship(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $batch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'total_points' => 1,
            'status' => 'pending',
        ]);

        GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'batch_id' => $batch->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $this->assertTrue(GpsBatch::pending()->exists());
        $this->assertCount(1, $batch->points()->get());

        $analysis = GpsAnalysis::create([
            'empresa_id' => $this->empresa->id,
            'batch_id' => $batch->id,
            'session_id' => $session->id,
            'vehicle_id' => 'VEH-1',
            'distance_km' => 12.5,
            'duration_seconds' => 900,
            'avg_speed_kmh' => 42.5,
            'max_speed_kmh' => 45,
            'min_speed_kmh' => 40,
            'stops_count' => 0,
            'stops_duration_seconds' => 0,
            'anomalies' => [],
            'started_at' => now(),
            'ended_at' => now()->addMinutes(15),
        ]);

        $this->assertTrue($batch->analysis->is($analysis));
        $this->assertTrue($analysis->batch->is($batch));
    }

    public function test_gps_alert_scopes_and_relations(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $alert = GpsAlert::create([
            'empresa_id' => $this->empresa->id,
            'vehicle_id' => 'VEH-1',
            'gps_point_id' => $point->id,
            'alert_type' => 'speeding',
            'severity' => 'high',
            'description' => 'Exceso de velocidad detectado',
        ]);

        $this->assertTrue($alert->point->is($point));
        $this->assertTrue($point->alerts->contains($alert));
        $this->assertTrue(GpsAlert::pending()->bySeverity('high')->byType('speeding')->exists());

        $alert->update(['is_acknowledged' => true, 'acknowledged_at' => now(), 'acknowledged_by' => 'admin@test.com']);

        $this->assertFalse(GpsAlert::pending()->exists());
    }

    public function test_geofence_circle_contains_point(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $geofence = Geofence::create([
            'empresa_id' => $this->empresa->id,
            'name' => 'Zona segura',
            'geofence_type' => 'circle',
            'center_lat' => -12.0464,
            'center_lng' => -77.0428,
            'radius_meters' => 500,
            'status' => 'active',
        ]);

        $this->assertTrue($geofence->isCircle());
        $this->assertFalse($geofence->isPolygon());
        $this->assertTrue($point->isWithinGeofence($geofence));
        $this->assertTrue(Geofence::active()->byEmpresa($this->empresa->id)->exists());
    }

    public function test_geofence_polygon_rejects_outside_point(): void
    {
        $geofence = Geofence::create([
            'empresa_id' => $this->empresa->id,
            'name' => 'Zona poligonal',
            'geofence_type' => 'polygon',
            'polygon' => [[0, 0], [0, 1], [1, 1], [1, 0]], // cuadrado
            'status' => 'active',
        ]);

        $pointInside = new GpsPoint(['latitude' => 0.5, 'longitude' => 0.5]);
        $pointOutside = new GpsPoint(['latitude' => 2, 'longitude' => 2]);

        $this->assertTrue($pointInside->isWithinGeofence($geofence));
        $this->assertFalse($pointOutside->isWithinGeofence($geofence));
    }

    public function test_geofence_polygon_with_less_than_3_vertices_throws(): void
    {
        $geofence = Geofence::create([
            'empresa_id' => $this->empresa->id,
            'name' => 'Zona invalida',
            'geofence_type' => 'polygon',
            'polygon' => [[0, 0], [0, 1]], // solo 2 vértices
            'status' => 'active',
        ]);

        $point = new GpsPoint(['latitude' => 0.5, 'longitude' => 0.5]);

        $this->expectException(\InvalidArgumentException::class);

        $point->isWithinGeofence($geofence);
    }

    public function test_gps_point_from_different_company_not_accessible(): void
    {
        $empresa1 = $this->empresa;
        $empresa2 = Empresa::create([
            'razon_social' => 'Otra Empresa GPS',
            'ruc' => '20987654321',
            'estado' => 'activo',
        ]);

        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        GpsPoint::create([
            'empresa_id' => $empresa1->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $this->assertCount(1, GpsPoint::where('empresa_id', $empresa1->id)->get());
        $this->assertCount(0, GpsPoint::where('empresa_id', $empresa2->id)->get());
    }

    public function test_gps_point_is_immutable(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $this->expectException(\LogicException::class);

        $point->update(['speed' => 99]);
    }

    public function test_gps_point_delete_without_bypass_throws(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $this->expectException(\LogicException::class);
        $point->delete();
    }

    public function test_gps_point_delete_bypass_allows_controlled_purge(): void
    {
        $device = $this->makeDevice();
        $session = $this->makeSession($device);

        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        GpsPoint::withMutationsAllowed(fn () => $point->delete());

        $this->assertDatabaseMissing('gps_points', ['id' => $point->id]);
    }

    public function test_soft_deleted_empresa_data_is_excluded_by_default(): void
    {
        $device = $this->makeDevice();

        $this->assertTrue(GpsDevice::query()->exists());

        $this->empresa->delete(); // soft delete

        $this->assertFalse(GpsDevice::query()->exists());
        $this->assertDatabaseHas('gps_devices', ['id' => $device->id]);
    }

    public function test_empresa_cannot_be_force_deleted_while_it_has_active_gps_data(): void
    {
        $this->makeDevice();
        $this->empresa->delete();

        $this->expectException(QueryException::class);

        $this->empresa->forceDelete();
    }
}
