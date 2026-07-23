<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Política de empresa soft-deleted: ver App\Models\Concerns\HasCompanyScope.
 */
class GpsSession extends Model
{
    use HasCompanyScope, HasFactory, HasUuid;

    protected $fillable = [
        'empresa_id',
        'vehicle_id',
        'device_id',
        'started_at',
        'ended_at',
        'status',
        'total_points',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'metadata' => 'array',
            'total_points' => 'integer',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class, 'device_id');
    }

    public function points(): HasMany
    {
        return $this->hasMany(GpsPoint::class, 'session_id');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(GpsBatch::class, 'session_id');
    }

    /**
     * Ultimo punto GPS conocido de la sesion (por `timestamp`, desempatando
     * por `id` si dos puntos comparten el mismo `timestamp` exacto).
     *
     * Usa `latestOfMany()` para resolverse con una unica subquery por
     * relacion al hacer eager loading en cadena
     * (`with('activeSession.latestPoint')`), evitando el problema N+1.
     */
    public function latestPoint(): HasOne
    {
        return $this->hasOne(GpsPoint::class, 'session_id')
            ->latestOfMany(['timestamp', 'id']);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }
}
