<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Validation\ValidationException;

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

    protected static function booted(): void
    {
        static::saving(function (self $vehicle): void {
            if ($vehicle->cliente_id === null) {
                return;
            }

            $cliente = Cliente::query()->withoutGlobalScopes()->find($vehicle->cliente_id);

            if ($cliente === null || $cliente->empresa_id !== $vehicle->empresa_id) {
                throw ValidationException::withMessages([
                    'cliente_id' => 'El cliente debe pertenecer a la misma empresa del vehículo.',
                ]);
            }
        });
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

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class);
    }

    public function renovaciones(): HasMany
    {
        return $this->hasMany(Renovacion::class);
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
