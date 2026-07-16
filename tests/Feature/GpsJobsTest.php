<?php

namespace Tests\Feature;

use App\Jobs\AnalyzeGpsRoute;
use App\Jobs\CleanupOldGpsData;
use App\Jobs\GenerateGpsReport;
use App\Jobs\ProcessGpsPoints;
use App\Models\Empresa;
use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use App\Models\User;
use App\Services\GpsAlertService;
use App\Services\GpsAnalysisService;
use App\Services\GpsExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class GpsJobsTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private GpsDevice $device;

    private GpsSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa Jobs Test',
            'ruc' => '20111222333',
            'estado' => 'activo',
        ]);

        $this->device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-JOBS-0001',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $this->session = GpsSession::create([
            'empresa_id' => $this->empresa->id,
            'device_id' => $this->device->id,
            'vehicle_id' => 'VEH-1',
            'started_at' => now(),
            'status' => 'active',
        ]);
    }

    private function createPoints(int $count, ?string $batchId = null): void
    {
        $start = now();

        for ($i = 0; $i < $count; $i++) {
            GpsPoint::create([
                'empresa_id' => $this->empresa->id,
                'session_id' => $this->session->id,
                'device_id' => $this->device->id,
                'batch_id' => $batchId,
                'latitude' => -12.0464 - ($i * 0.001),
                'longitude' => -77.0428 - ($i * 0.001),
                'speed' => 40 + $i,
                'timestamp' => $start->copy()->addSeconds($i * 30),
            ]);
        }
    }

    public function test_process_gps_points_creates_batch_and_dispatches_analysis(): void
    {
        Queue::fake();

        $this->createPoints(5);

        (new ProcessGpsPoints)->handle();

        $this->assertDatabaseCount('gps_batches', 1);

        $batch = GpsBatch::first();
        $this->assertSame('pending', $batch->status);
        $this->assertSame(5, $batch->total_points);
        $this->assertSame(5, GpsPoint::where('batch_id', $batch->id)->count());

        Queue::assertPushed(AnalyzeGpsRoute::class, fn (AnalyzeGpsRoute $job) => $job->batch->is($batch));
    }

    public function test_process_gps_points_ignores_already_grouped_points(): void
    {
        Queue::fake();

        $existingBatch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 2,
            'status' => 'completed',
        ]);

        $this->createPoints(2, $existingBatch->id);

        (new ProcessGpsPoints)->handle();

        $this->assertDatabaseCount('gps_batches', 1);
        Queue::assertNotPushed(AnalyzeGpsRoute::class);
    }

    public function test_process_gps_points_large_session_creates_multiple_batches_without_duplicating_points(): void
    {
        config(['gps.batch_size_points' => 1000]);

        // QUEUE_CONNECTION=sync en testing (ver phpunit.xml): AnalyzeGpsRoute
        // se ejecuta de forma síncrona al despachar, así que no hace falta
        // Queue::fake() ni disparar los jobs manualmente.
        $this->createPoints(2500);

        (new ProcessGpsPoints)->handle();

        $this->assertDatabaseCount('gps_batches', 3);

        // `gps_batches.id` es un UUID (ver migración), por lo que no refleja
        // orden de creación: se compara como multiset en vez de por posición.
        $batches = GpsBatch::all();

        $this->assertEqualsCanonicalizing([1000, 1000, 500], $batches->pluck('total_points')->all());
        $this->assertTrue($batches->every(fn (GpsBatch $batch) => $batch->status === 'completed'));
        $this->assertTrue($batches->every(fn (GpsBatch $batch) => $batch->processed_points === $batch->total_points));

        // Cada punto queda asociado a exactamente un batch (sin solapamiento entre lotes).
        foreach ($batches as $batch) {
            $this->assertSame(
                $batch->total_points,
                GpsPoint::where('batch_id', $batch->id)->count()
            );
        }

        $analyses = GpsAnalysis::all();

        $this->assertCount(3, $analyses);

        // Cada batch cubre puntos distintos: los 3 análisis deben tener distancias
        // distintas entre sí (si fueran iguales, indicaría que GpsBatch::points()
        // sigue filtrando por sesión en vez de por batch_id y los análisis están duplicados).
        $this->assertSame(3, $analyses->pluck('distance_km')->map(fn ($distance) => (string) $distance)->unique()->count());
    }

    public function test_analyze_gps_route_creates_analysis_and_completes_batch(): void
    {
        $batch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 3,
            'status' => 'pending',
        ]);

        $this->createPoints(3, $batch->id);

        (new AnalyzeGpsRoute($batch))->handle(app(GpsAnalysisService::class), app(GpsAlertService::class));

        $batch->refresh();

        $this->assertSame('completed', $batch->status);
        $this->assertSame(3, $batch->processed_points);
        $this->assertDatabaseCount('gps_analyses', 1);

        $analysis = GpsAnalysis::first();
        $this->assertSame($batch->id, $analysis->batch_id);
    }

    public function test_analyze_gps_route_marks_batch_completed_when_less_than_two_points(): void
    {
        $batch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 1,
            'status' => 'pending',
        ]);

        $this->createPoints(1, $batch->id);

        (new AnalyzeGpsRoute($batch))->handle(app(GpsAnalysisService::class), app(GpsAlertService::class));

        $batch->refresh();

        $this->assertSame('completed', $batch->status);
        $this->assertDatabaseCount('gps_analyses', 0);
    }

    public function test_cleanup_old_gps_data_archives_old_points_and_deletes_old_failed_batches(): void
    {
        $oldPoint = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now()->subDays(40),
        ]);

        GpsPoint::withMutationsAllowed(function () use ($oldPoint) {
            $oldPoint->forceFill(['created_at' => now()->subDays(40)])->save();
        });

        $recentPoint = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.0464,
            'longitude' => -77.0428,
            'timestamp' => now(),
        ]);

        $oldFailedBatch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 0,
            'status' => 'failed',
        ]);
        $oldFailedBatch->forceFill(['created_at' => now()->subDays(10)])->save();

        $recentFailedBatch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 0,
            'status' => 'failed',
        ]);

        (new CleanupOldGpsData)->handle();

        $this->assertNotNull($oldPoint->refresh()->archived_at);
        $this->assertNull($recentPoint->refresh()->archived_at);

        $this->assertDatabaseMissing('gps_batches', ['id' => $oldFailedBatch->id]);
        $this->assertDatabaseHas('gps_batches', ['id' => $recentFailedBatch->id]);
    }

    public function test_generate_gps_report_creates_csv_file(): void
    {
        Storage::fake('local');

        $user = User::factory()->create(['empresa_id' => $this->empresa->id]);

        $batch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 0,
            'status' => 'completed',
        ]);

        $analysis = GpsAnalysis::create([
            'empresa_id' => $this->empresa->id,
            'batch_id' => $batch->id,
            'session_id' => $this->session->id,
            'vehicle_id' => 'VEH-1',
            'distance_km' => 10,
            'duration_seconds' => 900,
            'avg_speed_kmh' => 40,
            'max_speed_kmh' => 50,
            'min_speed_kmh' => 30,
            'stops_count' => 0,
            'stops_duration_seconds' => 0,
            'anomalies' => [],
            'started_at' => now(),
            'ended_at' => now()->addMinutes(15),
        ]);

        (new GenerateGpsReport($analysis, $user, 'csv'))->handle(app(GpsExportService::class));

        Storage::disk('local')->assertExists(
            collect(Storage::disk('local')->files('gps-exports'))->first()
        );
    }

    public function test_generate_gps_report_rejects_unsupported_format(): void
    {
        $user = User::factory()->create(['empresa_id' => $this->empresa->id]);

        $batch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 0,
            'status' => 'completed',
        ]);

        $analysis = GpsAnalysis::create([
            'empresa_id' => $this->empresa->id,
            'batch_id' => $batch->id,
            'session_id' => $this->session->id,
            'vehicle_id' => 'VEH-1',
            'distance_km' => 10,
            'duration_seconds' => 900,
            'avg_speed_kmh' => 40,
            'max_speed_kmh' => 50,
            'min_speed_kmh' => 30,
            'stops_count' => 0,
            'stops_duration_seconds' => 0,
            'anomalies' => [],
            'started_at' => now(),
            'ended_at' => now()->addMinutes(15),
        ]);

        $this->expectException(InvalidArgumentException::class);

        (new GenerateGpsReport($analysis, $user, 'word'))->handle(app(GpsExportService::class));
    }
}
