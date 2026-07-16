<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Seguimiento de un reporte exportable (PDF/CSV/Excel) solicitado a demanda
 * sobre un {@see GpsAnalysis} (ver FASE 2.3, `App\Jobs\GenerateGpsReport`).
 *
 * Politica de empresa soft-deleted: ver App\Models\Concerns\HasCompanyScope.
 */
class GpsReport extends Model
{
    use HasCompanyScope, HasFactory, HasUuid;

    protected $fillable = [
        'empresa_id',
        'gps_analysis_id',
        'requested_by',
        'format',
        'status',
        'file_path',
        'error_message',
    ];

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function analysis(): BelongsTo
    {
        return $this->belongsTo(GpsAnalysis::class, 'gps_analysis_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }

    public function scopeByStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
