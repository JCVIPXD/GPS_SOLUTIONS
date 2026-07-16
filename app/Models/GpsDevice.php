<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }
}
