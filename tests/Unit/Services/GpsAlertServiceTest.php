<?php

namespace Tests\Unit\Services;

use App\Models\Empresa;
use App\Services\GpsAlertService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class GpsAlertServiceTest extends TestCase
{
    use RefreshDatabase;

    private GpsAlertService $service;

    private Empresa $empresa;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = new GpsAlertService;

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Alertas Test',
            'ruc' => '20555555555',
            'estado' => 'activo',
        ]);
    }

    public function test_create_alert_persists_valid_alert(): void
    {
        $alert = $this->service->createAlert(
            $this->empresa,
            'speeding',
            'high',
            'Exceso de velocidad: 130 km/h.'
        );

        $this->assertDatabaseHas('gps_alerts', [
            'id' => $alert->id,
            'empresa_id' => $this->empresa->id,
            'alert_type' => 'speeding',
            'severity' => 'high',
        ]);
    }

    public function test_create_alert_rejects_invalid_severity(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->createAlert($this->empresa, 'speeding', 'extreme', 'Severidad inválida.');
    }

    public function test_create_alert_rejects_invalid_type(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->createAlert($this->empresa, 'unknown_type', 'high', 'Tipo inválido.');
    }
}
