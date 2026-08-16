<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehiculo extends Model
{
    use HasCompanyScope, SoftDeletes;

    protected $fillable = [
        'empresa_id',
        'cliente_id',
        'placa',
        'marca',
        'modelo',
        'anio',
        'color',
        'vin',
        'motor',
        'estado_servicio',
        'tiene_videovigilancia',
    ];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'tiene_videovigilancia' => 'boolean',
        ];
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function gpsInstallations(): HasMany
    {
        return $this->hasMany(GpsInstallation::class, 'vehiculo_id');
    }

    public function activeGpsInstallation(): HasOne
    {
        return $this->hasOne(GpsInstallation::class, 'vehiculo_id')
            ->ofMany(['id' => 'MAX'], fn (Builder $query) => $query
                ->where('status', 'installed')
                ->where('es_activa', true));
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }
}
