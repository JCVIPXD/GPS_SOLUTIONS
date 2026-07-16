<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Política de empresa soft-deleted: ver App\Models\Concerns\HasCompanyScope.
 */
class Geofence extends Model
{
    use HasCompanyScope, HasFactory, HasUuid;

    protected $fillable = [
        'empresa_id',
        'name',
        'description',
        'polygon',
        'geofence_type',
        'radius_meters',
        'center_lat',
        'center_lng',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'polygon' => 'array',
            'radius_meters' => 'integer',
            'center_lat' => 'decimal:8',
            'center_lng' => 'decimal:8',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function isCircle(): bool
    {
        return $this->geofence_type === 'circle';
    }

    public function isPolygon(): bool
    {
        return $this->geofence_type === 'polygon';
    }

    /**
     * @return array{0: float|null, 1: float|null} [lat, lng]
     */
    public function center(): array
    {
        return [
            $this->center_lat !== null ? (float) $this->center_lat : null,
            $this->center_lng !== null ? (float) $this->center_lng : null,
        ];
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
