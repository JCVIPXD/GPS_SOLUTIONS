<?php

namespace App\Services;

use App\Jobs\AnalyzeGpsRoute;
use App\Models\GpsAnalysis;
use App\Models\GpsBatch;
use App\Models\GpsPoint;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Cálculos matemáticos sobre trayectorias GPS: distancia, velocidad,
 * paradas y anomalías. Es el servicio más sensible del módulo GPS porque
 * sus resultados alimentan alertas y reportes.
 */
class GpsAnalysisService
{
    private const EARTH_RADIUS_KM = 6371.0;

    /** Saltos de distancia mayores a esto entre dos puntos consecutivos se ignoran (teletransporte/ruido GPS). */
    private const MAX_STEP_DISTANCE_KM = 100.0;

    /** Velocidades por encima de esto son físicamente imposibles para un vehículo terrestre. */
    private const MAX_REALISTIC_SPEED_KMH = 300.0;

    private const STOP_MIN_DURATION_SECONDS = 60;

    /** Radio de clustering para detectar paradas (~50 metros en grados). */
    private const STOP_CLUSTER_RADIUS_KM = 0.05;

    private const HARSH_BRAKING_DELTA_KMH = 20.0;

    private const HARSH_BRAKING_WINDOW_SECONDS = 5;

    private const HARD_TURN_DELTA_DEGREES = 90.0;

    private const HARD_TURN_WINDOW_SECONDS = 3;

    /** Umbral por defecto de exceso de velocidad (zona urbana). Ver nota en detectAnomalies(). */
    private const DEFAULT_SPEEDING_THRESHOLD_KMH = 80.0;

    /** Si distancia_ruta / distancia_directa supera esta razón, se marca la ruta como inusual (solo se loguea). */
    private const ROUTE_EFFICIENCY_RATIO = 2.0;

    /**
     * Orquesta el análisis completo de un lote: distancia, velocidades,
     * paradas y anomalías. Persiste el resultado en {@see GpsAnalysis}.
     *
     * Carga los puntos del batch y envuelve el cálculo en su propia
     * transacción. Si ya tienes los puntos cargados (p. ej. en
     * {@see AnalyzeGpsRoute}), usa {@see self::analyzeBatchWithPoints()}
     * para evitar una segunda consulta y transacciones anidadas.
     */
    public function analyzeBatch(GpsBatch $batch): GpsAnalysis
    {
        $batch->loadMissing('session');

        /** @var Collection<int, GpsPoint> $points */
        $points = $batch->points()->orderBy('timestamp')->get();

        return DB::transaction(fn () => $this->computeAndPersist($batch, $points));
    }

    /**
     * Igual que {@see self::analyzeBatch()} pero reutiliza una colección de
     * puntos ya cargada por el llamador, sin volver a consultarlos ni abrir
     * una transacción propia (se asume que el llamador ya está dentro de
     * una transacción cuando corresponda).
     *
     * @param  Collection<int, GpsPoint>  $points
     */
    public function analyzeBatchWithPoints(GpsBatch $batch, Collection $points): GpsAnalysis
    {
        return $this->computeAndPersist($batch, $points);
    }

    /**
     * @param  Collection<int, GpsPoint>  $points
     */
    private function computeAndPersist(GpsBatch $batch, Collection $points): GpsAnalysis
    {
        $batch->loadMissing('session');

        if ($points->count() < 2) {
            Log::warning('GpsAnalysisService: batch con menos de 2 puntos, se genera análisis vacío.', [
                'batch_id' => $batch->id,
                'points_count' => $points->count(),
            ]);

            return $this->persistEmptyAnalysis($batch, $points);
        }

        $pointsArray = $points->all();

        $distance = $this->calculateDistance($pointsArray);
        $speeds = $this->calculateSpeeds($pointsArray);
        $stops = $this->detectStops($pointsArray);
        $anomalies = $this->detectAnomalies($pointsArray);

        $this->logIfRouteIsUnusual($batch, $points, $distance);

        $startedAt = $points->first()->timestamp;
        $endedAt = $points->last()->timestamp;

        return GpsAnalysis::create([
            'empresa_id' => $batch->empresa_id,
            'batch_id' => $batch->id,
            'session_id' => $batch->session_id,
            'vehicle_id' => $batch->session?->vehicle_id,
            'distance_km' => round($distance, 4),
            'duration_seconds' => max(0, $startedAt->diffInSeconds($endedAt)),
            'avg_speed_kmh' => round($speeds['avg_kmh'], 2),
            'max_speed_kmh' => round($speeds['max_kmh'], 2),
            'min_speed_kmh' => round($speeds['min_kmh'], 2),
            'stops_count' => count($stops),
            'stops_duration_seconds' => (int) array_sum(array_column($stops, 'duration_seconds')),
            'anomalies' => $anomalies,
            'started_at' => $startedAt,
            'ended_at' => $endedAt,
        ]);
    }

    /**
     * Suma de distancias Haversine entre puntos consecutivos (ordenados por
     * timestamp). Ignora saltos > {@see self::MAX_STEP_DISTANCE_KM}.
     *
     * @param  GpsPoint[]  $points
     * @return float Distancia total en kilómetros.
     */
    public function calculateDistance(array $points): float
    {
        $sorted = $this->sortByTimestamp($points);

        if (count($sorted) < 2) {
            return 0.0;
        }

        $total = 0.0;

        for ($i = 1; $i < count($sorted); $i++) {
            $step = $this->haversine(
                (float) $sorted[$i - 1]->latitude,
                (float) $sorted[$i - 1]->longitude,
                (float) $sorted[$i]->latitude,
                (float) $sorted[$i]->longitude,
            );

            if ($step > self::MAX_STEP_DISTANCE_KM) {
                Log::warning('GpsAnalysisService: salto de distancia ignorado (posible teletransporte/error GPS).', [
                    'from_point_id' => $sorted[$i - 1]->id,
                    'to_point_id' => $sorted[$i]->id,
                    'distance_km' => $step,
                ]);

                continue;
            }

            $total += $step;
        }

        return $total;
    }

    /**
     * Calcula velocidad promedio/máxima/mínima. Usa `speed` del dispositivo
     * cuando está disponible; si no, estima a partir de distancia/tiempo
     * entre puntos consecutivos. Descarta velocidades > 300 km/h.
     *
     * @param  GpsPoint[]  $points
     * @return array{avg_kmh: float, max_kmh: float, min_kmh: float}
     */
    public function calculateSpeeds(array $points): array
    {
        $sorted = $this->sortByTimestamp($points);
        $speeds = [];

        foreach ($sorted as $index => $point) {
            $speed = $point->speed !== null
                ? (float) $point->speed
                : $this->estimateSpeed($sorted, $index);

            if ($speed === null) {
                continue;
            }

            if ($speed > self::MAX_REALISTIC_SPEED_KMH) {
                Log::warning('GpsAnalysisService: velocidad inválida descartada (> 300 km/h).', [
                    'point_id' => $point->id,
                    'speed' => $speed,
                ]);

                continue;
            }

            $speeds[] = $speed;
        }

        if (empty($speeds)) {
            return ['avg_kmh' => 0.0, 'max_kmh' => 0.0, 'min_kmh' => 0.0];
        }

        return [
            'avg_kmh' => array_sum($speeds) / count($speeds),
            'max_kmh' => max($speeds),
            'min_kmh' => min($speeds),
        ];
    }

    /**
     * Detecta paradas: clusters de puntos cercanos (< 50 m) sostenidos por
     * más de 60 segundos.
     *
     * @param  GpsPoint[]  $points
     * @return array<int, array{start_time: Carbon, end_time: Carbon, duration_seconds: int, location: array{0: float, 1: float}}>
     */
    public function detectStops(array $points): array
    {
        $sorted = $this->sortByTimestamp($points);
        $stops = [];

        if (count($sorted) < 2) {
            return $stops;
        }

        $clusterStart = $sorted[0];
        $clusterEnd = $sorted[0];

        for ($i = 1; $i < count($sorted); $i++) {
            $point = $sorted[$i];

            $distanceFromClusterStart = $this->haversine(
                (float) $clusterStart->latitude,
                (float) $clusterStart->longitude,
                (float) $point->latitude,
                (float) $point->longitude,
            );

            if ($distanceFromClusterStart <= self::STOP_CLUSTER_RADIUS_KM) {
                $clusterEnd = $point;

                continue;
            }

            $this->recordStopIfLongEnough($stops, $clusterStart, $clusterEnd);

            $clusterStart = $point;
            $clusterEnd = $point;
        }

        $this->recordStopIfLongEnough($stops, $clusterStart, $clusterEnd);

        return $stops;
    }

    /**
     * Detecta eventos anómalos: exceso de velocidad, frenado brusco y giro
     * brusco.
     *
     * Nota: el umbral de "speeding" usa un valor fijo por defecto
     * ({@see self::DEFAULT_SPEEDING_THRESHOLD_KMH}) porque todavía no existe
     * configuración de límites de velocidad por empresa/zona; cuando esa
     * configuración exista (ver ARCHITECTURE_GPS_DETAILED.md), debe
     * inyectarse aquí en lugar de la constante.
     *
     * @param  GpsPoint[]  $points
     * @return array<int, array{type: string, timestamp: Carbon, value: float, point_id: int}>
     */
    public function detectAnomalies(array $points): array
    {
        $sorted = $this->sortByTimestamp($points);
        $anomalies = [];
        $previous = null;

        foreach ($sorted as $point) {
            $speed = $point->speed !== null ? (float) $point->speed : null;

            if ($speed !== null && $speed > self::DEFAULT_SPEEDING_THRESHOLD_KMH && $speed <= self::MAX_REALISTIC_SPEED_KMH) {
                $anomalies[] = [
                    'type' => 'speeding',
                    'timestamp' => $point->timestamp,
                    'value' => $speed,
                    'point_id' => $point->id,
                ];
            }

            if ($previous !== null) {
                $seconds = $previous->timestamp->diffInSeconds($point->timestamp);

                if ($seconds > 0 && $seconds <= self::HARSH_BRAKING_WINDOW_SECONDS
                    && $previous->speed !== null && $point->speed !== null) {
                    $delta = (float) $previous->speed - (float) $point->speed;

                    if ($delta > self::HARSH_BRAKING_DELTA_KMH) {
                        $anomalies[] = [
                            'type' => 'harsh_braking',
                            'timestamp' => $point->timestamp,
                            'value' => $delta,
                            'point_id' => $point->id,
                        ];
                    }
                }

                if ($seconds > 0 && $seconds <= self::HARD_TURN_WINDOW_SECONDS
                    && $previous->heading !== null && $point->heading !== null) {
                    $headingDelta = $this->headingDelta((float) $previous->heading, (float) $point->heading);

                    if ($headingDelta > self::HARD_TURN_DELTA_DEGREES) {
                        $anomalies[] = [
                            'type' => 'hard_turn',
                            'timestamp' => $point->timestamp,
                            'value' => $headingDelta,
                            'point_id' => $point->id,
                        ];
                    }
                }
            }

            $previous = $point;
        }

        return $anomalies;
    }

    /**
     * Distancia en línea recta entre dos puntos (Haversine). Se usa para
     * calcular la "eficiencia de ruta" (distancia real vs. distancia directa).
     */
    public function directDistance(GpsPoint $start, GpsPoint $end): float
    {
        return $this->haversine(
            (float) $start->latitude,
            (float) $start->longitude,
            (float) $end->latitude,
            (float) $end->longitude,
        );
    }

    private function persistEmptyAnalysis(GpsBatch $batch, Collection $points): GpsAnalysis
    {
        $first = $points->first();
        $timestamp = $first?->timestamp ?? now();

        return GpsAnalysis::create([
            'empresa_id' => $batch->empresa_id,
            'batch_id' => $batch->id,
            'session_id' => $batch->session_id,
            'vehicle_id' => $batch->session?->vehicle_id,
            'distance_km' => 0,
            'duration_seconds' => 0,
            'avg_speed_kmh' => 0,
            'max_speed_kmh' => 0,
            'min_speed_kmh' => 0,
            'stops_count' => 0,
            'stops_duration_seconds' => 0,
            'anomalies' => [],
            'started_at' => $timestamp,
            'ended_at' => $timestamp,
        ]);
    }

    private function logIfRouteIsUnusual(GpsBatch $batch, Collection $points, float $distance): void
    {
        $direct = $this->directDistance($points->first(), $points->last());

        if ($distance > 0 && $direct > 0 && ($distance / $direct) > self::ROUTE_EFFICIENCY_RATIO) {
            Log::warning('GpsAnalysisService: ruta inusual detectada (distancia real >> distancia directa).', [
                'batch_id' => $batch->id,
                'distance_km' => $distance,
                'direct_distance_km' => $direct,
            ]);
        }
    }

    private function recordStopIfLongEnough(array &$stops, GpsPoint $start, GpsPoint $end): void
    {
        $durationSeconds = $start->timestamp->diffInSeconds($end->timestamp);

        if ($durationSeconds >= self::STOP_MIN_DURATION_SECONDS) {
            $stops[] = [
                'start_time' => $start->timestamp,
                'end_time' => $end->timestamp,
                'duration_seconds' => $durationSeconds,
                'location' => [(float) $start->latitude, (float) $start->longitude],
            ];
        }
    }

    private function estimateSpeed(array $sorted, int $index): ?float
    {
        if ($index === 0) {
            return null;
        }

        $previous = $sorted[$index - 1];
        $current = $sorted[$index];

        $seconds = $previous->timestamp->diffInSeconds($current->timestamp);

        if ($seconds <= 0) {
            return null;
        }

        $distanceKm = $this->haversine(
            (float) $previous->latitude,
            (float) $previous->longitude,
            (float) $current->latitude,
            (float) $current->longitude,
        );

        return ($distanceKm / $seconds) * 3600;
    }

    private function headingDelta(float $from, float $to): float
    {
        $delta = fmod(abs($to - $from), 360);

        return $delta > 180 ? 360 - $delta : $delta;
    }

    /**
     * @param  GpsPoint[]  $points
     * @return GpsPoint[]
     */
    private function sortByTimestamp(array $points): array
    {
        $sorted = $points;

        usort($sorted, fn (GpsPoint $a, GpsPoint $b) => $a->timestamp <=> $b->timestamp);

        return $sorted;
    }

    /**
     * Fórmula de Haversine: distancia en km entre dos coordenadas sobre una
     * esfera con el radio de la Tierra.
     */
    private function haversine(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLng = deg2rad($lng2 - $lng1);

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1Rad) * cos($lat2Rad) * sin($deltaLng / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return self::EARTH_RADIUS_KM * $c;
    }
}
