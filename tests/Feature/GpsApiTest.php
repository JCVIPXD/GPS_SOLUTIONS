<?php

namespace Tests\Feature;

use App\Jobs\GenerateGpsReport;
use App\Models\Empresa;
use App\Models\GpsAlert;
use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\GpsPoint;
use App\Models\GpsReport;
use App\Models\GpsSession;
use App\Models\User;
use App\Models\Vehiculo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GpsApiTest extends TestCase
{
    use RefreshDatabase;

    private Empresa $empresa;

    private User $user;

    private GpsDevice $device;

    private GpsSession $session;

    protected function setUp(): void
    {
        parent::setUp();

        $this->empresa = Empresa::create([
            'razon_social' => 'Empresa API Test',
            'ruc' => '20111222444',
            'estado' => 'activo',
        ]);

        $this->user = User::factory()->create(['empresa_id' => $this->empresa->id]);

        $this->device = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-API-0001',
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

    private function trackPayload(array $overrides = []): array
    {
        return array_merge([
            'device_id' => $this->device->id,
            'latitude' => -12.046,
            'longitude' => -77.043,
            'speed' => 50.0,
            'accuracy' => 8.0,
            'timestamp' => now()->toIso8601String(),
            'source' => 'simulator',
        ], $overrides);
    }

    // --- GpsTrackController -------------------------------------------------

    public function test_guest_cannot_ingest_gps_point(): void
    {
        $this->postJson('/api/gps/track', $this->trackPayload())->assertUnauthorized();
    }

    public function test_post_gps_track_ingests_point(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/gps/track', $this->trackPayload());

        $response->assertCreated();
        $response->assertJsonPath('data.latitude', -12.046);

        $this->assertDatabaseHas('gps_points', ['device_id' => $this->device->id]);
    }

    public function test_post_gps_track_rejects_invalid_accuracy(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/gps/track', $this->trackPayload(['accuracy' => 501]));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('accuracy');
    }

    public function test_post_gps_track_rejects_device_from_other_empresa(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Otra Empresa',
            'ruc' => '20111222555',
            'estado' => 'activo',
        ]);

        $otherDevice = GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'IMEI-API-0002',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->postJson('/api/gps/track', $this->trackPayload(['device_id' => $otherDevice->id]));

        $response->assertForbidden();
    }

    // --- GpsDeviceController ------------------------------------------------

    public function test_get_gps_devices_lists_company_devices_with_active_session_and_last_point(): void
    {
        $point = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.046,
            'longitude' => -77.043,
            'speed' => 42.5,
            'timestamp' => now(),
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/devices');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $this->device->id);
        $response->assertJsonPath('data.0.imei', $this->device->imei);
        $response->assertJsonPath('data.0.active_session.id', $this->session->id);
        $response->assertJsonPath('data.0.active_session.vehicle_id', $this->session->vehicle_id);
        $response->assertJsonPath('data.0.active_session.last_point.id', $point->id);
        $response->assertJsonPath('data.0.active_session.last_point.speed', 42.5);
    }

    public function test_get_gps_devices_returns_active_session_even_when_a_newer_ended_session_exists(): void
    {
        // Sesion activa vigente, iniciada antes.
        $this->session->update(['started_at' => now()->subHour()]);

        // Sesion finalizada mas reciente que la activa: no debe "ganar" la
        // resolucion de `activeSession` por tener un `started_at` mayor.
        GpsSession::create([
            'empresa_id' => $this->empresa->id,
            'device_id' => $this->device->id,
            'vehicle_id' => 'VEH-1',
            'started_at' => now(),
            'ended_at' => now(),
            'status' => 'ended',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/devices');

        $response->assertOk();
        $response->assertJsonPath('data.0.id', $this->device->id);
        $response->assertJsonPath('data.0.active_session.id', $this->session->id);
        $response->assertJsonPath('data.0.active_session.status', 'active');
    }

    public function test_get_gps_devices_returns_null_session_when_device_has_no_active_session(): void
    {
        $idleDevice = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-API-IDLE',
            'device_type' => 'simulator',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/devices');

        $response->assertOk();
        $response->assertJsonCount(2, 'data');

        $idle = collect($response->json('data'))->firstWhere('id', $idleDevice->id);
        $this->assertNotNull($idle);
        $this->assertNull($idle['active_session']);
    }

    public function test_get_gps_devices_serializes_active_installation_vehicle_or_null(): void
    {
        $vehicle = Vehiculo::create([
            'empresa_id' => $this->empresa->id,
            'placa' => 'MON-123',
            'marca' => 'Toyota',
            'modelo' => 'Hilux',
            'estado_servicio' => 'activo',
        ]);

        $installation = GpsInstallation::create([
            'empresa_id' => $this->empresa->id,
            'vehiculo_id' => $vehicle->id,
            'gps_device_id' => $this->device->id,
            'imei' => $this->device->imei,
            'fecha_instalacion' => now()->toDateString(),
            'fecha_vencimiento' => now()->addYear()->toDateString(),
            'status' => 'installed',
            'es_activa' => true,
        ]);

        $unassignedDevice = GpsDevice::create([
            'empresa_id' => $this->empresa->id,
            'imei' => 'IMEI-API-UNASSIGNED',
            'device_type' => 'simulator',
            'status' => 'inactive',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/devices');

        $response->assertOk();

        $devices = collect($response->json('data'));
        $installedDevice = $devices->firstWhere('id', $this->device->id);
        $idleDevice = $devices->firstWhere('id', $unassignedDevice->id);

        $this->assertArrayHasKey('active_installation', $installedDevice);
        $this->assertSame([
            'id' => $installation->id,
            'status' => 'installed',
            'vehicle' => [
                'id' => $vehicle->id,
                'placa' => 'MON-123',
            ],
        ], $installedDevice['active_installation']);
        $this->assertArrayHasKey('active_installation', $idleDevice);
        $this->assertNull($idleDevice['active_installation']);
    }

    public function test_get_gps_devices_excludes_devices_from_other_empresa(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Otra Empresa Devices',
            'ruc' => '20111222777',
            'estado' => 'activo',
        ]);

        GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'IMEI-API-OTHER',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/devices');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $this->device->id);
    }

    // --- GpsSessionController ------------------------------------------------

    public function test_post_gps_sessions_creates_session(): void
    {
        $response = $this->actingAs($this->user)->postJson('/api/gps/sessions', [
            'device_id' => $this->device->id,
            'vehicle_id' => 'VEH-2',
        ]);

        $response->assertCreated();
        $this->assertDatabaseHas('gps_sessions', ['vehicle_id' => 'VEH-2', 'status' => 'active']);
    }

    public function test_patch_gps_sessions_updates_status_to_ended(): void
    {
        $response = $this->actingAs($this->user)->patchJson("/api/gps/sessions/{$this->session->id}", [
            'status' => 'ended',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.status', 'ended');

        $this->assertNotNull($this->session->refresh()->ended_at);
    }

    public function test_delete_gps_sessions_ends_session(): void
    {
        $response = $this->actingAs($this->user)->deleteJson("/api/gps/sessions/{$this->session->id}");

        $response->assertNoContent();
        $this->assertSame('ended', $this->session->refresh()->status);
    }

    // --- GpsAnalysisController ------------------------------------------------

    public function test_get_gps_session_current_returns_last_point(): void
    {
        $older = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.0,
            'longitude' => -77.0,
            'timestamp' => now()->subMinutes(5),
        ]);

        $latest = GpsPoint::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'device_id' => $this->device->id,
            'latitude' => -12.1,
            'longitude' => -77.1,
            'timestamp' => now(),
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/gps/sessions/{$this->session->id}/current");

        $response->assertOk();
        $response->assertJsonPath('data.id', $latest->id);
    }

    public function test_get_gps_session_current_returns_404_when_no_points(): void
    {
        $this->actingAs($this->user)
            ->getJson("/api/gps/sessions/{$this->session->id}/current")
            ->assertNotFound();
    }

    public function test_get_gps_batch_analysis_returns_analysis_with_alerts(): void
    {
        $batch = GpsBatch::create([
            'empresa_id' => $this->empresa->id,
            'session_id' => $this->session->id,
            'total_points' => 2,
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

        GpsAlert::create([
            'empresa_id' => $this->empresa->id,
            'vehicle_id' => 'VEH-1',
            'gps_analysis_id' => $analysis->id,
            'alert_type' => 'speeding',
            'severity' => 'high',
            'description' => 'Exceso de velocidad detectado: 130 km/h.',
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/gps/batches/{$batch->id}/analysis");

        $response->assertOk();
        $response->assertJsonPath('data.id', $analysis->id);
        $response->assertJsonCount(1, 'data.alerts');
    }

    // --- GpsAlertController ------------------------------------------------

    public function test_get_gps_alerts_filters_by_severity(): void
    {
        GpsAlert::create([
            'empresa_id' => $this->empresa->id,
            'vehicle_id' => 'VEH-1',
            'alert_type' => 'speeding',
            'severity' => 'high',
            'description' => 'Alerta alta',
        ]);

        GpsAlert::create([
            'empresa_id' => $this->empresa->id,
            'vehicle_id' => 'VEH-1',
            'alert_type' => 'harsh_braking',
            'severity' => 'medium',
            'description' => 'Alerta media',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/alerts?severity=high');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.severity', 'high');
    }

    public function test_patch_gps_alerts_acknowledge(): void
    {
        $alert = GpsAlert::create([
            'empresa_id' => $this->empresa->id,
            'vehicle_id' => 'VEH-1',
            'alert_type' => 'speeding',
            'severity' => 'high',
            'description' => 'Alerta alta',
        ]);

        $response = $this->actingAs($this->user)->patchJson("/api/gps/alerts/{$alert->id}/acknowledge", [
            'notes' => 'Revisado con el conductor.',
        ]);

        $response->assertOk();
        $response->assertJsonPath('data.is_acknowledged', true);

        $alert->refresh();
        $this->assertTrue($alert->is_acknowledged);
        $this->assertSame((string) $this->user->id, $alert->acknowledged_by);
        $this->assertSame('Revisado con el conductor.', $alert->metadata['acknowledgement_notes'] ?? null);
    }

    // --- GpsReportController ------------------------------------------------

    public function test_post_gps_reports_dispatches_generation_job(): void
    {
        Queue::fake();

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

        $response = $this->actingAs($this->user)->postJson('/api/gps/reports', [
            'analysis_id' => $analysis->id,
            'format' => 'csv',
        ]);

        $response->assertStatus(202);
        $response->assertJsonPath('status', 'generating');

        $this->assertDatabaseHas('gps_reports', [
            'gps_analysis_id' => $analysis->id,
            'status' => 'queued',
            'format' => 'csv',
        ]);

        Queue::assertPushed(GenerateGpsReport::class);
    }

    public function test_get_gps_reports_lists_company_reports(): void
    {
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

        GpsReport::create([
            'empresa_id' => $this->empresa->id,
            'gps_analysis_id' => $analysis->id,
            'requested_by' => $this->user->id,
            'format' => 'csv',
            'status' => 'completed',
            'file_path' => 'gps-exports/fake.csv',
        ]);

        $response = $this->actingAs($this->user)->getJson('/api/gps/reports');

        $response->assertOk();
        $response->assertJsonCount(1, 'data');
    }

    public function test_get_gps_reports_download_returns_202_when_not_ready(): void
    {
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

        $report = GpsReport::create([
            'empresa_id' => $this->empresa->id,
            'gps_analysis_id' => $analysis->id,
            'requested_by' => $this->user->id,
            'format' => 'csv',
            'status' => 'processing',
        ]);

        $response = $this->actingAs($this->user)->getJson("/api/gps/reports/{$report->id}/download");

        $response->assertStatus(202);
        $response->assertJsonPath('status', 'processing');
    }

    public function test_get_gps_reports_download_returns_file_when_completed(): void
    {
        Storage::fake('local');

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

        Storage::disk('local')->put('gps-exports/report-completed.csv', "timestamp,latitude,longitude\n");

        $report = GpsReport::create([
            'empresa_id' => $this->empresa->id,
            'gps_analysis_id' => $analysis->id,
            'requested_by' => $this->user->id,
            'format' => 'csv',
            'status' => 'completed',
            'file_path' => 'gps-exports/report-completed.csv',
        ]);

        $response = $this->actingAs($this->user)->get("/api/gps/reports/{$report->id}/download");

        $response->assertOk();
    }

    public function test_get_gps_reports_download_rejects_other_company_report(): void
    {
        $otherEmpresa = Empresa::create([
            'razon_social' => 'Otra Empresa Reportes',
            'ruc' => '20111222666',
            'estado' => 'activo',
        ]);

        $otherDevice = GpsDevice::create([
            'empresa_id' => $otherEmpresa->id,
            'imei' => 'IMEI-API-0003',
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $otherSession = GpsSession::create([
            'empresa_id' => $otherEmpresa->id,
            'device_id' => $otherDevice->id,
            'vehicle_id' => 'VEH-OTHER',
            'started_at' => now(),
            'status' => 'active',
        ]);

        $otherBatch = GpsBatch::create([
            'empresa_id' => $otherEmpresa->id,
            'session_id' => $otherSession->id,
            'total_points' => 0,
            'status' => 'completed',
        ]);

        $otherAnalysis = GpsAnalysis::create([
            'empresa_id' => $otherEmpresa->id,
            'batch_id' => $otherBatch->id,
            'session_id' => $otherSession->id,
            'vehicle_id' => 'VEH-OTHER',
            'distance_km' => 5,
            'duration_seconds' => 300,
            'avg_speed_kmh' => 30,
            'max_speed_kmh' => 40,
            'min_speed_kmh' => 20,
            'stops_count' => 0,
            'stops_duration_seconds' => 0,
            'anomalies' => [],
            'started_at' => now(),
            'ended_at' => now()->addMinutes(5),
        ]);

        $otherReport = GpsReport::create([
            'empresa_id' => $otherEmpresa->id,
            'gps_analysis_id' => $otherAnalysis->id,
            'format' => 'csv',
            'status' => 'completed',
            'file_path' => 'gps-exports/other.csv',
        ]);

        $this->actingAs($this->user)
            ->getJson("/api/gps/reports/{$otherReport->id}/download")
            ->assertForbidden();
    }
}
