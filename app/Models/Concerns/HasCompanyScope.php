<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Excluye automáticamente de las queries los registros cuya `Empresa`
 * relacionada está soft-deleted.
 *
 * Política de borrado de `Empresa` (ver hallazgo crítico FASE 2.0):
 * - Un `delete()` normal sobre `Empresa` es un soft delete: sus datos GPS
 *   (dispositivos, sesiones, lotes, análisis, alertas, geofences) NO se
 *   eliminan ni en cascada, pero quedan "congelados" y deben dejar de
 *   aparecer en listados normales de la aplicación. Este scope se encarga
 *   de eso.
 * - Un `forceDelete()` sobre `Empresa` está bloqueado mientras existan
 *   registros dependientes, gracias a `restrictOnDelete()` en la FK
 *   `empresa_id` (ver migración `2026_07_16_011000_...`). Esto obliga a
 *   purgar/archivar los datos antes de poder eliminar la empresa
 *   definitivamente.
 *
 * No se aplica en `GpsPoint`: esa tabla se protege únicamente a nivel de
 * base de datos con `restrictOnDelete()`, porque sus puntos deben
 * conservarse para auditoría incluso si la empresa está soft-deleted.
 */
trait HasCompanyScope
{
    public static function bootHasCompanyScope(): void
    {
        static::addGlobalScope('active_company', function (Builder $query) {
            $query->whereHas('empresa', fn (Builder $q) => $q->whereNull('deleted_at'));
        });
    }
}
