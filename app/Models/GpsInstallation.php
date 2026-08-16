<?php

namespace App\Models;

use App\Models\Concerns\HasCompanyScope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class GpsInstallation extends Model
{
    use HasCompanyScope;

    protected $table = 'gps_instalaciones';

    protected $fillable = [
        'empresa_id',
        'vehiculo_id',
        'gps_device_id',
        'imei',
        'sim',
        'operador',
        'tecnologia',
        'fecha_instalacion',
        'tipo_vigencia',
        'periodo_meses',
        'fecha_vencimiento',
        'precio_instalacion',
        'precio_renovacion',
        'monto_mensual',
        'monto_anual',
        'descuento',
        'cortesia',
        'tipo_contrato',
        'observaciones_comerciales',
        'status',
        'es_activa',
        'removed_at',
    ];

    protected function casts(): array
    {
        return [
            'fecha_instalacion' => 'date',
            'fecha_vencimiento' => 'date',
            'removed_at' => 'datetime',
            'es_activa' => 'boolean',
            'periodo_meses' => 'integer',
            'precio_instalacion' => 'decimal:2',
            'precio_renovacion' => 'decimal:2',
            'monto_mensual' => 'decimal:2',
            'monto_anual' => 'decimal:2',
            'descuento' => 'decimal:2',
            'cortesia' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $installation): void {
            $vehicle = Vehiculo::query()->withoutGlobalScopes()->find($installation->vehiculo_id);

            if ($vehicle === null || $vehicle->empresa_id !== $installation->empresa_id) {
                throw ValidationException::withMessages([
                    'vehiculo_id' => 'El vehículo debe pertenecer a la misma empresa de la instalación.',
                ]);
            }

            $isActive = $installation->status === 'installed' && $installation->es_activa;

            if ($installation->gps_device_id === null) {
                if ($isActive) {
                    throw ValidationException::withMessages([
                        'gps_device_id' => 'Una instalación GPS activa debe tener un dispositivo asociado.',
                    ]);
                }

                return;
            }

            $device = GpsDevice::query()->withoutGlobalScopes()->find($installation->gps_device_id);

            if ($device === null || $device->empresa_id !== $installation->empresa_id) {
                throw ValidationException::withMessages([
                    'gps_device_id' => 'El dispositivo GPS debe pertenecer a la misma empresa de la instalación.',
                ]);
            }

            if ($installation->imei !== $device->imei) {
                throw ValidationException::withMessages([
                    'imei' => 'El IMEI debe coincidir con el dispositivo GPS seleccionado.',
                ]);
            }

            if (! $isActive) {
                return;
            }

            $hasAnotherActiveInstallation = static::query()
                ->withoutGlobalScopes()
                ->where('empresa_id', $installation->empresa_id)
                ->where('status', 'installed')
                ->where('es_activa', true)
                ->when($installation->exists, fn (Builder $query) => $query->whereKeyNot($installation->id))
                ->where(function (Builder $query) use ($installation): void {
                    $query->where('vehiculo_id', $installation->vehiculo_id)
                        ->orWhere('gps_device_id', $installation->gps_device_id);
                })
                ->exists();

            if ($hasAnotherActiveInstallation) {
                throw ValidationException::withMessages([
                    'gps_device_id' => 'El vehículo o el dispositivo ya tiene una instalación GPS activa.',
                ]);
            }
        });
    }

    public function empresa(): BelongsTo
    {
        return $this->belongsTo(Empresa::class);
    }

    public function vehiculo(): BelongsTo
    {
        return $this->belongsTo(Vehiculo::class, 'vehiculo_id');
    }

    public function device(): BelongsTo
    {
        return $this->belongsTo(GpsDevice::class, 'gps_device_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'installed')->where('es_activa', true);
    }

    public function scopeByEmpresa(Builder $query, int $empresaId): Builder
    {
        return $query->where('empresa_id', $empresaId);
    }
}
