<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use App\Models\Concerns\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Política de empresa soft-deleted: ver App\Models\Concerns\HasCompanyScope.
 */
class GpsAnalysis extends Model
{
    use HasCompanyScope, HasFactory, HasUuid;

    protected $fillable = [
        'empresa_id',
        'batch_id',
        'session_id',
        'vehicle_id',
        'distance_km',
        'duration_seconds',
        'avg_speed_kmh',
        'max_speed_kmh',
        'min_speed_kmh',
        'stops_count',
        'stops_duration_seconds',
        'anomalies',
        'started_at',
        'ended_at',
    ];

    protected function casts(): array
    {
        return [
            'distance_km' => 'decimal:4',
            'duration_seconds' => 'integer',
            'avg_speed_kmh' => 'decimal:2',
            'max_speed_kmh' => 'decimal:2',
            'min_speed_kmh' => 'decimal:2',
            'stops_count' => 'integer',
            'stops_duration_seconds' => 'integer',
            'anomalies' => 'array',
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(GpsBatch::class, 'batch_id');
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(GpsSession::class, 'session_id');
    }

    public function alerts(): HasMany
    {
        return $this->hasMany(GpsAlert::class, 'gps_analysis_id');
    }
}
