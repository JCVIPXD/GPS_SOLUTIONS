<?php

namespace App\Services;

use App\Models\Geofence;
use App\Models\GpsPoint;

/**
 * Chequeo de perímetros permitidos (geofences) contra puntos GPS.
 */
class GeofenceService
{
    /**
     * ¿Está el punto dentro del geofence dado?
     */
    public function checkViolations(GpsPoint $point, Geofence $geofence): bool
    {
        return $point->isWithinGeofence($geofence);
    }

    /**
     * Chequea el punto contra todos los geofences activos de su empresa.
     *
     * @return Geofence[] Geofences que el punto viola (está fuera de su perímetro).
     */
    public function checkAllViolations(GpsPoint $point): array
    {
        return Geofence::query()
            ->active()
            ->byEmpresa($point->empresa_id)
            ->get()
            ->reject(fn (Geofence $geofence) => $this->checkViolations($point, $geofence))
            ->values()
            ->all();
    }
}
