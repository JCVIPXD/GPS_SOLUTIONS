<?php

namespace Tests\Unit\Services;

use App\Models\Empresa;
use App\Models\Geofence;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Services\GeofenceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GeofenceServiceTest extends TestCase
{
    use RefreshDatabase;

    private GeofenceService $service;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GeofenceService;

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Geofence Test',
            'ruc' => '20777777777',
            'estado' => 'activo',
        ]);
    }

    public function test_check_violations_returns_true_when_point_is_inside(): void
    {
        $point = new GpsPoint(['latitude' => -12.0464, 'longitude' => -77.0428]);

        $geofence = Geofence::create([
            'empresa_id' => $this->empresa->id,
            'name' => 'Zona segura',
            'geofence_type' => 'circle',
            'center_lat' => -12.0464,
            'center_lng' => -77.0428,
            'radius_meters' => 500,
            'status' => 'active',
        ]);

        $this->assertTrue($this->service->checkViolations($point, $geofence));
    }

    public function test_check_all_violations_returns_geofences_the_point_is_outside_of(): void
    {
        $device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-GEOFENCE-0001',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $session = GpsSession::create([
            'empresa_id' => $this->empresa->id,
            'device_id' => $device->id,
            'started_at' => now(),
            'status' => 'active',
        ]);

        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        Geofence::create([
            'empresa_id' => $this->empresa->id,
            'name' => 'Zona lejana',
            'geofence_type' => 'circle',
            'center_lat' => 0,
            'center_lng' => 0,
            'radius_meters' => 100,
            'status' => 'active',
        ]);

        $violations = $this->service->checkAllViolations($point);

        $this->assertCount(1, $violations);
    }
}
