<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Política de empresa soft-deleted: ver App\Models\Concerns\HasCompanyScope.
 */
class GpsDevice extends Model
{
    use HasCompanyScope, HasFactory;

    protected $fillable = [
        'empresa_id',
        'imei',
        'device_type',
        'status',
        'battery_level',
        'last_ping_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'battery_level' => 'integer',
            'last_ping_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(GpsSession::class, 'device_id');
    }

    public function points(): HasMany
    {
        return $this->hasMany(GpsPoint::class, 'device_id');
    }

    public function installations(): HasMany
    {
        return $this->hasMany(GpsInstallation::class, 'gps_device_id');
    }

    public function activeInstallation(): HasOne
    {
        return $this->hasOne(GpsInstallation::class, 'gps_device_id')
            ->ofMany(['id' => 'MAX'], fn (Builder $query) => $query
                ->where('status', 'installed')
                ->where('es_activa', true));
    }

    /**
     * Sesion de rastreo activa mas reciente del dispositivo (si existe).
     *
     * Usa `ofMany()` con un closure para resolverse con una unica subquery
     * por relacion al hacer eager loading (`with('activeSession')`),
     * evitando el problema N+1 al listar dispositivos.
     *
     * IMPORTANTE: el filtro `status = active` debe ir dentro del closure
     * de `ofMany()`, no encadenado con `->where()` sobre la relacion. La
     * subquery de agregacion (MAX(started_at)) que usa `ofMany()` se
     * construye con un `newQuery()` propio y no hereda los `where()`
     * aplicados sobre la relacion; solo el closure de `ofMany()` se aplica
     * a esa subquery. Si el filtro se encadena fuera, la sesion mas
     * reciente por fecha (sin importar su status) puede ganar la
     * agregacion y luego ser descartada por el join, resolviendo
     * `activeSession` a `null` aunque exista una sesion activa vigente.
     */
    public function activeSession(): HasOne
    {
        return $this->hasOne(GpsSession::class, 'device_id')
            ->ofMany(
                ['started_at' => 'MAX'],
                fn (Builder $query) => $query->where('status', 'active')
            );
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }

    /**
     * Dispositivos de una empresa listos para la pantalla de monitoreo: con
     * su sesion activa y el ultimo punto GPS de esa sesion precargados
     * (evita N+1) y ordenados por IMEI.
     *
     * Centraliza la query que comparten `GpsDeviceController::index()` (API
     * JSON) y `GpsMonitorController::index()` (carga inicial de la pagina
     * Inertia de Monitoreo) para no duplicarla entre ambos controllers.
     */
    public function scopeForMonitoring(Builder $query, int $empresaId): Builder
    {
        return $query->byEmpresa($empresaId)
            ->with(['activeSession.latestPoint', 'activeInstallation.vehiculo'])
            ->orderBy('imei');
    }
}
