<?php

namespace Tests\Unit\Services;

use App\Exceptions\DeviceNotFoundException;
use App\Models\Empresa;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Services\GpsDataService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class GpsDataServiceTest extends TestCase
{
    use RefreshDatabase;

    private GpsDataService $service;

    private Empresa $empresa;

    private GpsDevice $device;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GpsDataService;

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa GPS Data Test',
            'ruc' => '20111111111',
            'estado' => 'activo',
        ]);

        $this->device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-DATA-0001',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);
    }

    private function basePoint(array $overrides = []): array
    {
        return array_merge([
            'device_id' => $this->device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'speed' => 40,
            'accuracy' => 8,
            'heading' => 90,
            'timestamp' => now(),
        ], $overrides);
    }

    public function test_ingest_point_creates_gps_point(): void
    {
        $point = $this->service->ingestPoint($this->basePoint());

        $this->assertInstanceOf(GpsPoint::class, $point);
        $this->assertDatabaseHas('gps_points', [
            'id' => $point->id,
            'device_id' => $this->device->id,
            'empresa_id' => $this->empresa->id,
        ]);
        $this->assertNotNull($point->session_id);
    }

    public function test_ingest_point_rejects_duplicate(): void
    {
        $first = $this->service->ingestPoint($this->basePoint());
        $this->assertNotNull($first);

        $duplicate = $this->service->ingestPoint($this->basePoint([
            'timestamp' => now()->addSeconds(2),
        ]));

        $this->assertNull($duplicate);
        $this->assertSame(1, GpsPoint::count());
    }

    public function test_ingest_point_enriches_with_geohash(): void
    {
        $point = $this->service->ingestPoint($this->basePoint());

        $this->assertNotEmpty($point->geohash);
        $this->assertSame(12, strlen($point->geohash));
    }

    public function test_ingest_point_validates_device_exists(): void
    {
        $this->expectException(DeviceNotFoundException::class);

        $this->service->ingestPoint($this->basePoint(['device_id' => 999999]));
    }

    public function test_ingest_point_rejects_low_accuracy(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->ingestPoint($this->basePoint(['accuracy' => 501]));
    }

    public function test_deduplication_does_not_cross_enterprise_boundary(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Otra Empresa GPS Data Test',
            'ruc' => '20222222222',
            'estado' => 'activo',
        ]);

        $otherDevice = GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'IMEI-DATA-0002',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $first = $this->service->ingestPoint($this->basePoint());
        $this->assertNotNull($first);
        $this->assertSame($this->empresa->id, $first->empresa_id);

        // Mismas coordenadas y timestamp cercano, pero dispositivo de OTRA
        // empresa: no debe descartarse como duplicado aunque coincidan
        // lat/lng/geohash, porque isDuplicate() debe filtrar por empresa_id.
        $second = $this->service->ingestPoint($this->basePoint([
            'device_id' => $otherDevice->id,
            'timestamp' => now()->addSeconds(2),
        ]));

        $this->assertNotNull($second);
        $this->assertSame($otherEmpresa->id, $second->empresa_id);
        $this->assertNotEquals($first->id, $second->id);
        $this->assertSame(2, GpsPoint::count());
    }

    public function test_is_duplicate_ignores_points_from_other_enterprise(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Otra Empresa GPS Data Test 2',
            'ruc' => '20333333333',
            'estado' => 'activo',
        ]);

        $otherDevice = GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'IMEI-DATA-0003',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $this->service->ingestPoint($this->basePoint(['device_id' => $otherDevice->id]));

        $data = $this->basePoint();
        $data['empresa_id'] = $this->empresa->id;
        $data['device_id'] = $this->device->id;
        $data['session_id'] = null;
        $this->service->enrichPoint($data);

        $candidate = new GpsPoint($data);

        $this->assertFalse($this->service->isDuplicate($candidate));
    }
}
