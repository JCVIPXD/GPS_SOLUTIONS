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
class GpsAlert extends Model
{
    use HasCompanyScope, HasFactory, HasUuid;

    protected $fillable = [
        'empresa_id',
        'vehicle_id',
        'gps_point_id',
        'gps_analysis_id',
        'alert_type',
        'severity',
        'description',
        'is_acknowledged',
        'acknowledged_at',
        'acknowledged_by',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'is_acknowledged' => 'boolean',
            'acknowledged_at' => 'datetime',
            'metadata' => 'array',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function point(): BelongsTo
    {
        return $this->belongsTo(GpsPoint::class, 'gps_point_id');
    }

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(GpsAnalysis::class, 'gps_analysis_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_acknowledged', false);
    }

    public function scopeBySeverity(Builder $query, string $severity): Builder
    {
        return $query->where('severity', $severity);
    }

    public function scopeByType(Builder $query, string $type): Builder
    {
        return $query->where('alert_type', $type);
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }
}
