<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

/**
 * Genera automáticamente un UUID como clave primaria al crear el modelo.
 * Se usa en las tablas del dominio GPS que necesitan IDs no secuenciales
 * (gps_sessions, gps_batches, gps_analyses, gps_alerts, geofences).
 */
trait HasUuid
{
    public function initializeHasUuid(): void
    {
        $this->keyType = 'string';
        $this->incrementing = false;
    }

    protected static function bootHasUuid(): void
    {
        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }
}
