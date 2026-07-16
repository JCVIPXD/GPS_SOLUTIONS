<?php

namespace App\Services;

use App\Events\GpsPointReceived;
use App\Exceptions\DeviceNotFoundException;
use App\Models\GpsBatch;
use App\Models\GpsDevice;
use App\Models\GpsPoint;
use App\Models\GpsSession;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;

/**
 * Orquestador principal de la ingesta de puntos GPS: valida el dispositivo,
 * resuelve/crea la sesión activa, deduplica, enriquece y persiste.
 */
class GpsDataService
{
    /** Ventana de deduplicación: puntos "iguales" dentro de estos segundos se descartan. */
    private const DEDUPLICATION_WINDOW_SECONDS = 10;

    /** Tolerancia en grados (~111 m) usada como fallback si el punto no tiene geohash. */
    private const DEDUPLICATION_DEGREES_TOLERANCE = 0.001;

    /** Prefijo de geohash usado para deduplicar (7 caracteres ≈ 150 m de resolución). */
    private const DEDUPLICATION_GEOHASH_PRECISION = 7;

    /** Accuracy (metros) por encima de la cual el punto se rechaza. */
    private const MAX_ACCURACY_METERS = 500.0;

    /** Umbral de puntos pendientes para procesar el batch de inmediato en vez de esperar. */
    private const BATCH_IMMEDIATE_THRESHOLD = 100;

    private const GEOHASH_BASE32 = '0123456789bcdefghjkmnpqrstuvwxyz';

    /**
     * Punto de entrada principal para toda captura GPS.
     *
     * @param  array<string, mixed>  $data  {device_id, latitude, longitude, speed, accuracy, heading, altitude, timestamp, vehicle_id, ...}
     * @return GpsPoint|null El punto creado, o `null` si fue descartado por ser un duplicado.
     *
     * @throws DeviceNotFoundException Si `device_id` no corresponde a un dispositivo registrado.
     * @throws InvalidArgumentException Si el punto no pasa las validaciones de enriquecimiento (ej. accuracy > 500m).
     */
    public function ingestPoint(array $data): ?GpsPoint
    {
        $device = GpsDevice::find($data['device_id'] ?? null);

        if (! $device) {
            throw new DeviceNotFoundException(
                "Dispositivo GPS con id [{$this->describeDeviceId($data)}] no existe."
            );
        }

        return DB::transaction(function () use ($data, $device) {
            $session = $this->getOrCreateSession($device, $data);

            $data['empresa_id'] = $device->empresa_id;
            $data['session_id'] = $session->id;
            $data['device_id'] = $device->id;

            $this->enrichPoint($data);

            $candidate = new GpsPoint($data);

            if ($this->isDuplicate($candidate)) {
                Log::info('GpsDataService: punto GPS duplicado descartado (ventana de deduplicación).', [
                    'device_id' => $device->id,
                    'session_id' => $session->id,
                ]);

                return null;
            }

            $point = GpsPoint::create($data);

            $session->increment('total_points');

            event(new GpsPointReceived($point));

            if ($this->shouldDispatchJob($session)) {
                Log::info('GpsDataService: umbral de puntos alcanzado, sesión lista para procesamiento en batch.', [
                    'session_id' => $session->id,
                ]);
            }

            return $point;
        });
    }

    /**
     * Deduplicación: ¿existe un punto muy similar del mismo dispositivo, en
     * la misma empresa, en los últimos
     * {@see self::DEDUPLICATION_WINDOW_SECONDS} segundos?
     *
     * Usa el prefijo de geohash cuando está disponible (más preciso y usa el
     * índice de la columna); si no, cae a un rango de lat/lng en grados.
     *
     * El filtro por `empresa_id` es obligatorio: sin él, dos dispositivos de
     * empresas distintas que reportan coordenadas iguales por coincidencia
     * podrían "deduplicarse" entre sí, filtrando datos de una empresa hacia
     * otra (ver hallazgo A1 del audit FASE 2.1).
     */
    public function isDuplicate(GpsPoint $newPoint): bool
    {
        $timestamp = $newPoint->timestamp instanceof Carbon
            ? $newPoint->timestamp
            : Carbon::parse($newPoint->timestamp);

        $query = GpsPoint::query()
            ->where('empresa_id', $newPoint->empresa_id)
            ->where('device_id', $newPoint->device_id)
            ->where('timestamp', '>=', $timestamp->copy()->subSeconds(self::DEDUPLICATION_WINDOW_SECONDS));

        if ($newPoint->geohash) {
            $prefix = substr($newPoint->geohash, 0, self::DEDUPLICATION_GEOHASH_PRECISION);
            $query->where('geohash', 'like', $prefix.'%');
        } else {
            $latitude = (float) $newPoint->latitude;
            $longitude = (float) $newPoint->longitude;

            $query->whereBetween('latitude', [$latitude - self::DEDUPLICATION_DEGREES_TOLERANCE, $latitude + self::DEDUPLICATION_DEGREES_TOLERANCE])
                ->whereBetween('longitude', [$longitude - self::DEDUPLICATION_DEGREES_TOLERANCE, $longitude + self::DEDUPLICATION_DEGREES_TOLERANCE]);
        }

        return $query->exists();
    }

    /**
     * Enriquece el array de datos in-place: calcula geohash y normaliza el
     * timestamp. Rechaza el punto si su accuracy excede el máximo permitido.
     *
     * @param  array<string, mixed>  $data
     *
     * @throws InvalidArgumentException Si accuracy > {@see self::MAX_ACCURACY_METERS}.
     */
    public function enrichPoint(array &$data): void
    {
        $latitude = (float) $data['latitude'];
        $longitude = (float) $data['longitude'];

        $data['geohash'] = $this->calculateGeohash($latitude, $longitude);

        if (isset($data['accuracy']) && (float) $data['accuracy'] > self::MAX_ACCURACY_METERS) {
            Log::warning('GpsDataService: punto GPS rechazado por baja precisión (accuracy > 500m).', [
                'device_id' => $data['device_id'] ?? null,
                'accuracy' => $data['accuracy'],
            ]);

            throw new InvalidArgumentException(
                "La precisión del punto GPS ({$data['accuracy']}m) excede el máximo permitido de ".self::MAX_ACCURACY_METERS.' metros.'
            );
        }

        $timestamp = isset($data['timestamp']) ? Carbon::parse($data['timestamp']) : now();
        $data['timestamp'] = $timestamp->greaterThan(now()) ? now() : $timestamp;

        // `gps_points` no tiene columna `vehicle_id`: el vehículo se resuelve
        // a nivel de sesión en getOrCreateSession(), no en el punto individual.
        unset($data['vehicle_id']);
    }

    /**
     * Decide si la sesión ya acumuló suficientes puntos pendientes como para
     * procesarlos ya, en lugar de esperar al ciclo periódico (ej. cada 5 min).
     *
     * Heurística:
     * - Si ya hay un batch 'processing' para la sesión, esperar (no duplicar trabajo).
     * - Si hay un batch 'pending' con más de 100 puntos, procesar ya.
     * - En cualquier otro caso, esperar el ciclo periódico.
     *
     * Nota: la creación/asignación real del batch ('ProcessGpsPoints' job) es
     * responsabilidad de una fase posterior (ver ARCHITECTURE_GPS_DETAILED.md);
     * este método solo expone la decisión para que ese job (o el propio
     * llamador) la use.
     */
    public function shouldDispatchJob(GpsSession $session): bool
    {
        $hasProcessingBatch = GpsBatch::query()
            ->where('session_id', $session->id)
            ->where('status', 'processing')
            ->exists();

        if ($hasProcessingBatch) {
            return false;
        }

        $pendingPoints = (int) GpsBatch::query()
            ->where('session_id', $session->id)
            ->where('status', 'pending')
            ->sum('total_points');

        return $pendingPoints > self::BATCH_IMMEDIATE_THRESHOLD;
    }

    /**
     * Geohash simplificado: codificación estándar en base32, tomando los
     * primeros N caracteres (12 por defecto, ver `gps_points.geohash`).
     */
    private function calculateGeohash(float $lat, float $lng, int $precision = 12): string
    {
        $latRange = [-90.0, 90.0];
        $lngRange = [-180.0, 180.0];

        $geohash = '';
        $bits = 0;
        $hashValue = 0;
        $isEven = true;

        while (strlen($geohash) < $precision) {
            if ($isEven) {
                $mid = ($lngRange[0] + $lngRange[1]) / 2;

                if ($lng >= $mid) {
                    $hashValue = ($hashValue << 1) + 1;
                    $lngRange[0] = $mid;
                } else {
                    $hashValue = $hashValue << 1;
                    $lngRange[1] = $mid;
                }
            } else {
                $mid = ($latRange[0] + $latRange[1]) / 2;

                if ($lat >= $mid) {
                    $hashValue = ($hashValue << 1) + 1;
                    $latRange[0] = $mid;
                } else {
                    $hashValue = $hashValue << 1;
                    $latRange[1] = $mid;
                }
            }

            $isEven = ! $isEven;

            if ($bits < 4) {
                $bits++;
            } else {
                $geohash .= self::GEOHASH_BASE32[$hashValue];
                $bits = 0;
                $hashValue = 0;
            }
        }

        return $geohash;
    }

    /**
     * Obtiene la sesión activa del dispositivo, o crea una nueva si no existe.
     * Si la sesión ya existe pero no tiene `vehicle_id` asignado y el punto
     * entrante trae uno, la actualiza.
     */
    private function getOrCreateSession(GpsDevice $device, array $data): GpsSession
    {
        $session = GpsSession::query()
            ->where('device_id', $device->id)
            ->where('status', 'active')
            ->latest('started_at')
            ->first();

        if ($session) {
            if (! $session->vehicle_id && ! empty($data['vehicle_id'])) {
                $session->update(['vehicle_id' => $data['vehicle_id']]);
            }

            return $session;
        }

        return GpsSession::create([
            'empresa_id' => $device->empresa_id,
            'device_id' => $device->id,
            'vehicle_id' => $data['vehicle_id'] ?? null,
            'started_at' => now(),
            'status' => 'active',
        ]);
    }

    private function describeDeviceId(array $data): string
    {
        return isset($data['device_id']) ? (string) $data['device_id'] : 'null';
    }
}
