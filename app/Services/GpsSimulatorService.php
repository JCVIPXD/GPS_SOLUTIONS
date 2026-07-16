<?php

namespace App\Services;

use App\Models\Empresa;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

/**
 * Generación de rutas y puntos GPS sintéticos, usados para pruebas y demos
 * (device_type = 'simulator').
 */
class GpsSimulatorService
{
    /**
     * @var array<string, array{min_speed: float, max_speed: float, interval_seconds: int, heading_jitter: float}>
     */
    private const PATTERN_CONFIG = [
        'highway' => ['min_speed' => 80.0, 'max_speed' => 120.0, 'interval_seconds' => 15, 'heading_jitter' => 5.0],
        'urban' => ['min_speed' => 20.0, 'max_speed' => 50.0, 'interval_seconds' => 8, 'heading_jitter' => 25.0],
        'zigzag' => ['min_speed' => 15.0, 'max_speed' => 45.0, 'interval_seconds' => 5, 'heading_jitter' => 70.0],
        'default' => ['min_speed' => 30.0, 'max_speed' => 60.0, 'interval_seconds' => 10, 'heading_jitter' => 15.0],
    ];

    /** Radio (en grados) del bucle circular simulado cuando start === end. */
    private const STATIONARY_LOOP_RADIUS_DEGREES = 0.0005;

    /**
     * Genera una ruta realista de N puntos entre `startCoords` y `endCoords`.
     *
     * @param  array{0: float, 1: float}  $startCoords  [lat, lng]
     * @param  array{0: float, 1: float}  $endCoords  [lat, lng]
     * @return array<int, array{lat: float, lng: float, speed: float, accuracy: float, heading: float, timestamp: Carbon}>
     *
     * @throws InvalidArgumentException Si `$durationSeconds` < 10.
     */
    public function generateRoute(
        Empresa $empresa,
        array $startCoords,
        array $endCoords,
        int $durationSeconds,
        string $routePattern = 'default',
    ): array {
        if ($durationSeconds < 10) {
            throw new InvalidArgumentException('La duración de la ruta simulada debe ser de al menos 10 segundos.');
        }

        $config = self::PATTERN_CONFIG[$routePattern] ?? self::PATTERN_CONFIG['default'];

        [$startLat, $startLng] = $startCoords;
        [$endLat, $endLng] = $endCoords;

        $isStationary = $startLat === $endLat && $startLng === $endLng;
        $totalPoints = max(2, (int) floor($durationSeconds / $config['interval_seconds']) + 1);
        $baseHeading = $isStationary ? 0.0 : $this->bearing($startLat, $startLng, $endLat, $endLng);
        $startTime = now();

        $points = [];

        for ($i = 0; $i < $totalPoints; $i++) {
            $progress = $totalPoints > 1 ? $i / ($totalPoints - 1) : 0.0;

            [$lat, $lng] = $isStationary
                ? $this->stationaryLoopCoordinates($startLat, $startLng, $progress)
                : $this->interpolateCoordinates($startLat, $startLng, $endLat, $endLng, $progress);

            $heading = $isStationary
                ? fmod($baseHeading + ($progress * 360), 360)
                : $this->jitterHeading($baseHeading, $config['heading_jitter']);

            $point = $this->generatePoint(
                lat: $lat,
                lng: $lng,
                speed: $this->speedForProgress($progress, $config),
                accuracy: (float) random_int(5, 20),
                heading: $heading,
            );

            $point['timestamp'] = $startTime->copy()->addSeconds((int) round($i * $config['interval_seconds']));

            $points[] = $point;
        }

        return $points;
    }

    /**
     * Genera un punto GPS individual con ruido realista (distribución
     * gaussiana aproximada a partir de `accuracy`).
     *
     * @return array{lat: float, lng: float, speed: float, accuracy: float, heading: float}
     */
    public function generatePoint(
        float $lat,
        float $lng,
        float $speed = 50.0,
        float $accuracy = 8.0,
        ?float $heading = null,
    ): array {
        // Conversión aproximada de metros de error a grados de latitud/longitud.
        $noiseDegrees = $accuracy / 111_000;

        return [
            'lat' => $lat + $this->gaussianNoise($noiseDegrees),
            'lng' => $lng + $this->gaussianNoise($noiseDegrees),
            'speed' => max(0.0, round($speed, 2)),
            'accuracy' => round($accuracy, 2),
            'heading' => $heading !== null ? fmod($heading + 360, 360) : (float) random_int(0, 359),
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function interpolateCoordinates(float $startLat, float $startLng, float $endLat, float $endLng, float $progress): array
    {
        return [
            $startLat + (($endLat - $startLat) * $progress),
            $startLng + (($endLng - $startLng) * $progress),
        ];
    }

    /**
     * @return array{0: float, 1: float}
     */
    private function stationaryLoopCoordinates(float $centerLat, float $centerLng, float $progress): array
    {
        $angle = 2 * M_PI * $progress;

        return [
            $centerLat + (self::STATIONARY_LOOP_RADIUS_DEGREES * sin($angle)),
            $centerLng + (self::STATIONARY_LOOP_RADIUS_DEGREES * cos($angle)),
        ];
    }

    /**
     * Velocidad suavizada: rampa de aceleración/desaceleración en el primer
     * y último 10% del recorrido, con ruido leve alrededor de la velocidad
     * de crucero del patrón.
     *
     * @param  array{min_speed: float, max_speed: float}  $config
     */
    private function speedForProgress(float $progress, array $config): float
    {
        $cruiseSpeed = ($config['min_speed'] + $config['max_speed']) / 2;
        $ramp = min(1.0, min($progress, 1 - $progress) / 0.1);
        $variance = ($config['max_speed'] - $config['min_speed']) / 2;
        $noise = $this->gaussianNoise($variance * 0.15);

        return max(0.0, ($cruiseSpeed * $ramp) + $noise);
    }

    /**
     * Rumbo inicial (bearing) en grados entre dos coordenadas.
     */
    private function bearing(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
        $deltaLngRad = deg2rad($lng2 - $lng1);

        $y = sin($deltaLngRad) * cos($lat2Rad);
        $x = (cos($lat1Rad) * sin($lat2Rad)) - (sin($lat1Rad) * cos($lat2Rad) * cos($deltaLngRad));

        return fmod(rad2deg(atan2($y, $x)) + 360, 360);
    }

    private function jitterHeading(float $baseHeading, float $jitterDegrees): float
    {
        return fmod($baseHeading + $this->gaussianNoise($jitterDegrees) + 360, 360);
    }

    /**
     * Ruido gaussiano vía transformada de Box-Muller, usado para simular el
     * error típico de un receptor GPS real.
     */
    private function gaussianNoise(float $stdDev): float
    {
        if ($stdDev <= 0.0) {
            return 0.0;
        }

        $u1 = max(mt_rand() / mt_getrandmax(), PHP_FLOAT_EPSILON);
        $u2 = mt_rand() / mt_getrandmax();

        $z0 = sqrt(-2.0 * log($u1)) * cos(2.0 * M_PI * $u2);

        return $z0 * $stdDev;
    }
}
