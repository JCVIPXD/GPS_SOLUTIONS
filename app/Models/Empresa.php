<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Política de borrado (ver hallazgo crítico FASE 2.0):
 * - `delete()` es un soft delete: no dispara cascada/restricción alguna en
 *   las FKs de los modelos GPS relacionados. Esos modelos usan
 *   `App\Models\Concerns\HasCompanyScope` para dejar de listar los datos de
 *   una empresa soft-deleted en las queries normales.
 * - `forceDelete()` está bloqueado por `restrictOnDelete()` en la FK
 *   `empresa_id` de gps_devices, gps_sessions, gps_batches, gps_analyses,
 *   gps_alerts, geofences y gps_points mientras existan registros
 *   dependientes: hay que purgar/archivar esos datos antes de poder
 *   eliminar la empresa definitivamente.
 */
#[Fillable(['razon_social', 'nombre_comercial', 'ruc', 'telefono', 'correo', 'direccion', 'estado'])]
class Empresa extends Model
{
    use SoftDeletes;

    /**
     * Usuarios pertenecientes a la empresa.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * Dispositivos GPS registrados para la empresa.
     */
    public function gpsDevices(): HasMany
    {
        return $this->hasMany(GpsDevice::class);
    }

    public function clientes(): HasMany
    {
        return $this->hasMany(Cliente::class);
    }

    public function vehiculos(): HasMany
    {
        return $this->hasMany(Vehiculo::class);
    }

    public function gpsInstallations(): HasMany
    {
        return $this->hasMany(GpsInstallation::class);
    }

    /**
     * Sesiones de rastreo GPS de la empresa.
     */
    public function gpsSessions(): HasMany
    {
        return $this->hasMany(GpsSession::class);
    }

    /**
     * Geofences (perímetros permitidos) de la empresa.
     */
    public function geofences(): HasMany
    {
        return $this->hasMany(Geofence::class);
    }
}
