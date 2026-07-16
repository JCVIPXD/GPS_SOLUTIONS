<?php

namespace App\Models;

use App\Jobs\ProcessGpsPoints;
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
class GpsBatch extends Model
{
    use HasCompanyScope, HasFactory, HasUuid;

    protected $fillable = [
        'empresa_id',
        'session_id',
        'total_points',
        'processed_points',
        'status',
        'error_message',
        'results_summary',
    ];

    protected function casts(): array
    {
        return [
            'total_points' => 'integer',
            'processed_points' => 'integer',
            'results_summary' => 'array',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GpsSession::class, 'session_id');
    }

    public function analysis(): HasOne
    {
        return $this->hasOne(GpsAnalysis::class, 'batch_id');
    }

    /**
     * Puntos GPS asignados específicamente a este lote (ver
     * {@see ProcessGpsPoints}, que asigna `gps_points.batch_id` al agrupar).
     */
    public function points(): HasMany
    {
        return $this->hasMany(GpsPoint::class, 'batch_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', 'pending');
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }
}
