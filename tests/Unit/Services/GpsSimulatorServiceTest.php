<?php

namespace Tests\Unit\Services;

use App\Models\Empresa;
use App\Services\GpsSimulatorService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class GpsSimulatorServiceTest extends TestCase
{
    use RefreshDatabase;

    private GpsSimulatorService $service;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GpsSimulatorService;

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Simulador Test',
            'ruc' => '20112233445',
            'estado' => 'activo',
        ]);
    }

    public function test_generate_route_creates_n_points(): void
    {
        $route = $this->service->generateRoute(
            $this->empresa,
            [-12.0464, -77.0428],
            [-12.1234, -77.1234],
            100,
            'default'
        );

        $this->assertGreaterThan(1, count($route));

        foreach ($route as $point) {
            $this->assertArrayHasKey('lat', $point);
            $this->assertArrayHasKey('lng', $point);
            $this->assertArrayHasKey('speed', $point);
            $this->assertArrayHasKey('accuracy', $point);
            $this->assertArrayHasKey('heading', $point);
            $this->assertArrayHasKey('timestamp', $point);
        }
    }

    public function test_generate_route_respects_duration(): void
    {
        $durationSeconds = 120;

        $route = $this->service->generateRoute(
            $this->empresa,
            [-12.0464, -77.0428],
            [-12.0500, -77.0500],
            $durationSeconds,
            'default'
        );

        $first = $route[0]['timestamp'];
        $last = $route[array_key_last($route)]['timestamp'];

        $this->assertLessThanOrEqual($durationSeconds, $first->diffInSeconds($last));
    }

    public function test_generate_route_urban_pattern(): void
    {
        $route = $this->service->generateRoute(
            $this->empresa,
            [-12.0464, -77.0428],
            [-12.0500, -77.0500],
            120,
            'urban'
        );

        $maxSpeed = max(array_column($route, 'speed'));

        // El patrón urbano no debería alcanzar velocidades de autopista.
        $this->assertLessThan(80, $maxSpeed);
    }

    public function test_generate_route_throws_for_duration_shorter_than_ten_seconds(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->generateRoute($this->empresa, [-12.0, -77.0], [-12.1, -77.1], 5);
    }

    public function test_generate_route_with_equal_start_and_end_generates_circular_route(): void
    {
        $route = $this->service->generateRoute(
            $this->empresa,
            [-12.0464, -77.0428],
            [-12.0464, -77.0428],
            60,
            'default'
        );

        $this->assertGreaterThan(1, count($route));
    }
}
