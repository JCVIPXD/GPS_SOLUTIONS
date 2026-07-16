<?php

namespace Tests\Unit\Services;

use App\Models\Empresa;
use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Services\GpsExportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;
use Tests\TestCase;

class GpsExportServiceTest extends TestCase
{
    use RefreshDatabase;

    private GpsExportService $service;

    private GpsAnalysis $analysis;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');

        $this->service = new GpsExportService;

        $empresa = Empresa::create([
            'razon_social' => 'Empresa Export Test',
            'ruc' => '20999999999',
            'estado' => 'activo',
        ]);

        $device = GpsDevice::create([
            'empresa_id' => $empresa->id,
            'imei' => 'IMEI-EXPORT-0001',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $session = GpsSession::create([
            'empresa_id' => $empresa->id,
            'device_id' => $device->id,
            'started_at' => now(),
            'status' => 'active',
        ]);

        GpsPoint::create([
            'empresa_id' => $empresa->id,
            'session_id' => $session->id,
            'device_id' => $device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'speed' => 40,
            'timestamp' => now(),
        ]);

        $batch = GpsBatch::create([
            'empresa_id' => $empresa->id,
            'session_id' => $session->id,
            'total_points' => 1,
            'status' => 'completed',
        ]);

        $this->analysis = GpsAnalysis::create([
            'empresa_id' => $empresa->id,
            'batch_id' => $batch->id,
            'session_id' => $session->id,
            'distance_km' => 0,
            'duration_seconds' => 0,
            'avg_speed_kmh' => 40,
            'max_speed_kmh' => 40,
            'min_speed_kmh' => 40,
            'stops_count' => 0,
            'stops_duration_seconds' => 0,
            'anomalies' => [],
            'started_at' => now(),
            'ended_at' => now(),
        ]);
    }

    public function test_to_csv_exports_points_of_the_analyzed_session(): void
    {
        $path = $this->service->toCSV($this->analysis);

        Storage::disk('local')->assertExists($path);
    }

    public function test_to_pdf_throws_when_dompdf_is_not_installed(): void
    {
        if (class_exists(Pdf::class)) {
            $this->markTestSkipped('barryvdh/laravel-dompdf está instalado; el caso "no instalado" no aplica.');
        }

        $this->expectException(RuntimeException::class);

        $this->service->toPDF($this->analysis);
    }

    public function test_to_excel_throws_when_phpspreadsheet_is_not_installed(): void
    {
        if (class_exists(Spreadsheet::class)) {
            $this->markTestSkipped('phpoffice/phpspreadsheet está instalado; el caso "no instalado" no aplica.');
        }

        $this->expectException(RuntimeException::class);

        $this->service->toExcel($this->analysis);
    }
}
