<?php

namespace App\Models;

use App\Jobs\CleanupOldGpsData;
use App\Jobs\ProcessGpsPoints;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Punto GPS crudo: inmutable por auditoría.
 *
 * No se aplica `HasCompanyScope` aquí: `gps_points` no se filtra por
 * empresas soft-deleted porque debe conservarse íntegro para auditoría
 * incluso si la empresa propietaria fue eliminada lógicamente. La FK
 * `empresa_id` usa `restrictOnDelete()`, así que tampoco puede perderse
 * su referencia si la empresa se hard-deletea.
 */
class GpsPoint extends Model
{
    use HasFactory;

    /**
     * Puntos GPS inmutables: solo se registra created_at (doc FASE 2.0).
     */
    const UPDATED_AT = null;

    /**
     * Bandera de bypass para permitir mutar/eliminar puntos GPS dentro de
     * procesos de purga/archivado controlados (ver {@see withMutationsAllowed()}).
     */
    private static bool $mutationsAllowed = false;

    protected $fillable = [
        'empresa_id',
        'session_id',
        'device_id',
        'batch_id',
        'latitude',
        'longitude',
        'speed',
        'accuracy',
        'heading',
        'altitude',
        'geohash',
        'timestamp',
        'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:8',
            'longitude' => 'decimal:8',
            'speed' => 'decimal:2',
            'accuracy' => 'decimal:2',
            'heading' => 'decimal:2',
            'altitude' => 'decimal:2',
            'timestamp' => 'datetime',
            'archived_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $model) {
            if (! static::$mutationsAllowed) {
                throw new \LogicException(
                    'GpsPoint es inmutable por auditoría. Use GpsPoint::withMutationsAllowed() '
                    .'para procesos de purga/archivado controlados.'
                );
            }
        });

        static::deleting(function (self $model) {
            if (! static::$mutationsAllowed) {
                throw new \LogicException(
                    'GpsPoint es inmutable por auditoría. Use GpsPoint::withMutationsAllowed() '
                    .'para procesos de purga/archivado controlados.'
                );
            }
        });
    }

    /**
     * Permite mutar o eliminar puntos GPS dentro del callback dado,
     * saltando la protección de inmutabilidad. Pensado exclusivamente
     * para procesos de purga/archivado controlados (ej. cumplimiento de
     * políticas de retención de datos), nunca para el flujo normal de
     * la aplicación.
     */
    public static function withMutationsAllowed(callable $callback): mixed
    {
        static::$mutationsAllowed = true;

        try {
            return $callback();
        } finally {
            static::$mutationsAllowed = false;
        }
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GpsSession::class, 'session_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class, 'device_id');
    }

    /**
     * Lote de procesamiento al que fue asignado este punto (nullable
     * mientras no haya sido agrupado por {@see ProcessGpsPoints}).
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(GpsBatch::class, 'batch_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(GpsAlert::class, 'gps_point_id');
    }

    /**
     * Determina si el punto cae dentro del perímetro de una geofence.
     */
    public function isWithinGeofence(Geofence $geofence): bool
    {
        if ($geofence->isCircle()) {
            [$centerLat, $centerLng] = $geofence->center();

            if ($centerLat === null || $centerLng === null || $geofence->radius_meters === null) {
                return false;
            }

            return $this->distanceTo(new self([
                'latitude' => $centerLat,
                'longitude' => $centerLng,
            ])) * 1000 <= $geofence->radius_meters;
        }

        return $this->pointInPolygon((float) $this->latitude, (float) $this->longitude, $geofence->polygon ?? []);
    }

    /**
     * Distancia Haversine en kilómetros entre este punto y otro.
     */
    public function distanceTo(GpsPoint $other): float
    {
        $earthRadiusKm = 6371;

        $lat1 = deg2rad((float) $this->latitude);
        $lon1 = deg2rad((float) $this->longitude);
        $lat2 = deg2rad((float) $other->latitude);
        $lon2 = deg2rad((float) $other->longitude);

        $deltaLat = $lat2 - $lat1;
        $deltaLon = $lon2 - $lon1;

        $a = sin($deltaLat / 2) ** 2
            + cos($lat1) * cos($lat2) * sin($deltaLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }

    /**
     * Ray-casting algorithm para polígonos [[lat, lng], ...].
     */
    private function pointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $this->validatePolygon($polygon);

        $inside = false;
        $count = count($polygon);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$latI, $lngI] = $polygon[$i];
            [$latJ, $lngJ] = $polygon[$j];

            $intersects = ($lngI > $lng) !== ($lngJ > $lng)
                && $lat < ($latJ - $latI) * ($lng - $lngI) / ($lngJ - $lngI) + $latI;

            if ($intersects) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    /**
     * Valida que el polígono tenga al menos 3 vértices [lat, lng].
     *
     * @throws \InvalidArgumentException
     */
    private function validatePolygon(array $polygon): void
    {
        if (count($polygon) < 3) {
            throw new \InvalidArgumentException('El polígono debe tener al menos 3 vértices.');
        }

        foreach ($polygon as $vertex) {
            if (! is_array($vertex) || count($vertex) !== 2) {
                throw new \InvalidArgumentException('Cada vértice del polígono debe ser [lat, lng].');
            }
        }
    }

    public function scopeBySession(Builder $query, string $sessionId): Builder
    {
        return $query->where('session_id', $sessionId);
    }

    public function scopeByDevice(Builder $query, int $deviceId): Builder
    {
        return $query->where('device_id', $deviceId);
    }

    public function scopeRecent(Builder $query, int $days = 7): Builder
    {
        return $query->where('timestamp', '>=', now()->subDays($days));
    }

    /**
     * Puntos que aún no fueron agrupados en un {@see GpsBatch} por
     * {@see ProcessGpsPoints}.
     */
    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->whereNull('batch_id');
    }

    /**
     * Puntos que todavía no fueron marcados como archivados por
     * {@see CleanupOldGpsData}.
     */
    public function scopeNotArchived(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
