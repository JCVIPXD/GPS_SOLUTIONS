<?php

namespace App\Console\Commands;

use App\Jobs\AnalyzeGpsRoute;
use App\Jobs\ProcessGpsPoints;
use App\Models\Empresa;
use App\Models\GpsAlert;
use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsSession;
use App\Services\GpsAlertService;
use App\Services\GpsAnalysisService;
use App\Services\GpsDataService;
use App\Services\GpsSimulatorService;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Testing end-to-end del flujo GPS (ingesta -> batching -> análisis) sin
 * necesidad de hardware real: crea una empresa/dispositivo de prueba, genera
 * una ruta sintética con {@see GpsSimulatorService}, la ingesta a través de
 * {@see GpsDataService} y ejecuta {@see ProcessGpsPoints} + {@see AnalyzeGpsRoute}
 * de forma síncrona, reportando métricas y alertas resultantes.
 *
 * Pensado exclusivamente para entornos de desarrollo/QA manual, nunca para
 * producción (crea datos de prueba reales en la base de datos configurada).
 */
class GpsSimulateFlowCommand extends Command
{
    /**
     * Patrones de ruta soportados por {@see GpsSimulatorService}.
     */
    private const VALID_PATTERNS = ['highway', 'urban', 'zigzag', 'default'];

    /** Duración simulada del recorrido Lima -> Arequipa. */
    private const ROUTE_DURATION_SECONDS = 5 * 3600;

    private const LIMA_COORDS = [-12.046373, -77.042793];

    private const AREQUIPA_COORDS = [-16.398888, -71.535900];

    protected $signature = 'gps:simulate-flow
        {--empresa=testing : Etiqueta descriptiva de la empresa de prueba a crear}
        {--points=500 : Cantidad de puntos GPS a ingestar (máximo limitado por la duración de la ruta)}
        {--pattern=highway : Patrón de conducción simulado (highway, urban, zigzag, default)}';

    protected $description = 'Simula el flujo GPS completo (ingesta, batching y análisis) sin hardware real, para testing manual.';

    public function handle(
        GpsDataService $gpsDataService,
        GpsAnalysisService $analysisService,
        GpsAlertService $alertService,
        GpsSimulatorService $simulatorService,
    ): int {
        $pattern = $this->resolvePattern();
        $numPoints = $this->resolvePointsOption();

        if ($numPoints === null) {
            return self::FAILURE;
        }

        $this->info('GPS Simulated Flow Test');
        $this->line('');

        [$empresa, $device] = $this->setupEmpresaAndDevice();

        $route = $this->generateRoute($simulatorService, $empresa, $pattern, $numPoints);

        [$ingested, $duplicated, $rejected] = $this->ingestPoints($gpsDataService, $device, $route);

        $session = $this->resolveSession($device);

        if (! $session) {
            $this->warn('No se creó ninguna sesión: ningún punto fue ingestado exitosamente.');

            return self::FAILURE;
        }

        $this->runProcessGpsPoints();

        $batches = GpsBatch::query()->where('session_id', $session->id)->get();
        $this->info("   Batches creados: {$batches->count()}");
        $this->line('');

        [$analysisCount, $alertsCount] = $this->runAnalysis($batches, $analysisService, $alertService);

        $this->reportResults($batches, $ingested, $duplicated, $rejected, $analysisCount, $alertsCount);

        $this->line('');
        $this->info('Testing completado.');
        $this->info("Empresa: {$empresa->id}, Dispositivo: {$device->id}, Sesión: {$session->id}");

        return self::SUCCESS;
    }

    private function resolvePattern(): string
    {
        $pattern = (string) $this->option('pattern');

        if (! in_array($pattern, self::VALID_PATTERNS, true)) {
            $this->warn("Patrón '{$pattern}' no reconocido, se usará 'default'. Patrones válidos: ".implode(', ', self::VALID_PATTERNS).'.');

            return 'default';
        }

        return $pattern;
    }

    private function resolvePointsOption(): ?int
    {
        $numPoints = (int) $this->option('points');

        if ($numPoints <= 0) {
            $this->error("El valor de --points debe ser un entero positivo (recibido: {$this->option('points')}).");

            return null;
        }

        return $numPoints;
    }

    /**
     * @return array{0: Empresa, 1: GpsDevice}
     */
    private function setupEmpresaAndDevice(): array
    {
        $this->info('1. Setup: creando empresa y dispositivo de prueba...');

        $label = (string) $this->option('empresa');
        $ruc = sprintf('9%010d', now()->timestamp);

        $empresa = Empresa::firstOrCreate(
            ['ruc' => $ruc],
            [
                'razon_social' => "Testing GPS ({$label}) ".now()->format('H:i:s'),
                'estado' => 'activo',
            ],
        );

        $device = GpsDevice::create([
            'empresa_id' => $empresa->id,
            'imei' => 'SIM'.now()->timestamp.Str::upper(Str::random(3)),
            'device_type' => 'simulator',
            'status' => 'active',
        ]);

        $this->info("   Empresa: {$empresa->razon_social} (ID: {$empresa->id})");
        $this->info("   Dispositivo: {$device->imei} (ID: {$device->id})");
        $this->line('');

        return [$empresa, $device];
    }

    /**
     * @return array<int, array{lat: float, lng: float, speed: float, accuracy: float, heading: float, timestamp: Carbon}>
     */
    private function generateRoute(GpsSimulatorService $simulatorService, Empresa $empresa, string $pattern, int $numPoints): array
    {
        $this->info('2. Generando ruta simulada (Lima -> Arequipa)...');

        $route = $simulatorService->generateRoute(
            empresa: $empresa,
            startCoords: self::LIMA_COORDS,
            endCoords: self::AREQUIPA_COORDS,
            durationSeconds: self::ROUTE_DURATION_SECONDS,
            routePattern: $pattern,
        );

        $available = count($route);
        $route = array_slice($route, 0, $numPoints);

        if ($available < $numPoints) {
            $this->warn("Solo se pudieron generar {$available} puntos para el patrón '{$pattern}' en 5 horas (se solicitaron {$numPoints}).");
        }

        $this->info('   Puntos generados: '.count($route)." (patrón '{$pattern}')");
        $this->info('   Duración simulada: ~5 horas');
        $this->line('');

        return $route;
    }

    /**
     * @param  array<int, array<string, mixed>>  $route
     * @return array{0: int, 1: int, 2: int} [ingestados, duplicados, rechazados]
     */
    private function ingestPoints(GpsDataService $gpsDataService, GpsDevice $device, array $route): array
    {
        $this->info('3. Ingesta de puntos GPS...');

        $ingested = 0;
        $duplicated = 0;
        $rejected = 0;

        $bar = $this->output->createProgressBar(count($route));
        $bar->start();

        foreach ($route as $point) {
            try {
                $gpsPoint = $gpsDataService->ingestPoint([
                    'device_id' => $device->id,
                    'vehicle_id' => 'TEST-VEHICLE-001',
                    'latitude' => $point['lat'],
                    'longitude' => $point['lng'],
                    'speed' => $point['speed'] ?? null,
                    'accuracy' => $point['accuracy'] ?? 8.0,
                    'heading' => $point['heading'] ?? null,
                    'timestamp' => $point['timestamp'],
                ]);

                $gpsPoint ? $ingested++ : $duplicated++;
            } catch (InvalidArgumentException) {
                $rejected++;
            } catch (Throwable $e) {
                $rejected++;
                $this->warn("   Punto descartado por error inesperado: {$e->getMessage()}");
            }

            $bar->advance();
        }

        $bar->finish();
        $this->line('');
        $this->info("   Puntos ingestados: {$ingested}");
        $this->info("   Duplicados descartados: {$duplicated}");
        $this->info("   Rechazados (validación): {$rejected}");
        $this->line('');

        return [$ingested, $duplicated, $rejected];
    }

    private function resolveSession(GpsDevice $device): ?GpsSession
    {
        return GpsSession::query()
            ->where('device_id', $device->id)
            ->latest('started_at')
            ->first();
    }

    private function runProcessGpsPoints(): void
    {
        $this->info('4. Ejecutando ProcessGpsPoints job...');

        // `ProcessGpsPoints::handle()` despacha `AnalyzeGpsRoute::dispatch()`
        // para cada batch creado. Se usa `Queue::fake()` aquí porque el
        // análisis se ejecuta explícitamente y de forma síncrona en el paso
        // 5: sin esto, el job quedaría además encolado en la conexión real
        // (`QUEUE_CONNECTION`) y un worker lo re-procesaría más tarde,
        // generando un `GpsAnalysis` y alertas duplicadas para el mismo batch.
        Queue::fake();

        $startTime = microtime(true);
        (new ProcessGpsPoints)->handle();
        $duration = round(microtime(true) - $startTime, 2);

        $this->info("   Duración: {$duration}s");
        $this->line('');
    }

    /**
     * @param  Collection<int, GpsBatch>  $batches
     * @return array{0: int, 1: int} [análisis completados, alertas detectadas]
     */
    private function runAnalysis(
        Collection $batches,
        GpsAnalysisService $analysisService,
        GpsAlertService $alertService,
    ): array {
        $this->info('5. Ejecutando AnalyzeGpsRoute jobs...');

        $analysisCount = 0;
        $alertsCount = 0;

        foreach ($batches as $batch) {
            try {
                $startTime = microtime(true);
                (new AnalyzeGpsRoute($batch))->handle($analysisService, $alertService);
                $duration = round(microtime(true) - $startTime, 2);

                $analysis = GpsAnalysis::query()->where('batch_id', $batch->id)->first();

                if ($analysis) {
                    $analysisCount++;
                    $alerts = GpsAlert::query()->where('gps_analysis_id', $analysis->id)->count();
                    $alertsCount += $alerts;

                    $this->line("   Batch {$batch->id}: {$analysis->distance_km} km, {$duration}s, {$alerts} alertas");
                } else {
                    $this->line("   Batch {$batch->id}: sin análisis (menos de 2 puntos), {$duration}s");
                }
            } catch (Throwable $e) {
                $this->warn("   Batch {$batch->id}: ERROR - {$e->getMessage()}");
            }
        }

        $this->info("   Análisis completados: {$analysisCount}");
        $this->info("   Alertas detectadas: {$alertsCount}");
        $this->line('');

        return [$analysisCount, $alertsCount];
    }

    /**
     * @param  Collection<int, GpsBatch>  $batches
     */
    private function reportResults(
        Collection $batches,
        int $ingested,
        int $duplicated,
        int $rejected,
        int $analysisCount,
        int $alertsCount,
    ): void {
        $this->info('6. Resultados finales:');
        $this->line('');

        $analyses = GpsAnalysis::query()->whereIn('batch_id', $batches->pluck('id'))->get();

        if ($analyses->isEmpty()) {
            $this->warn('No se generó ningún análisis (posible error o menos de 2 puntos ingestados).');

            return;
        }

        $this->table(
            ['Métrica', 'Valor'],
            [
                ['Distancia Total', round((float) $analyses->sum('distance_km'), 2).' km'],
                ['Velocidad Promedio', round((float) $analyses->avg('avg_speed_kmh'), 2).' km/h'],
                ['Velocidad Máxima', round((float) $analyses->max('max_speed_kmh'), 2).' km/h'],
                ['Paradas Detectadas', $analyses->sum('stops_count')],
                ['Anomalías Detectadas', $alertsCount],
                ['Puntos Ingestados', $ingested],
                ['Puntos Duplicados', $duplicated],
                ['Puntos Rechazados', $rejected],
                ['Batches Analizados', $analysisCount],
            ],
        );
    }
}
