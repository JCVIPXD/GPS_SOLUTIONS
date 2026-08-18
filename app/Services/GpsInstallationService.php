<?php

namespace App\Services;

use App\Models\GpsDevice;
use App\Models\GpsInstallation;
use App\Models\Vehiculo;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class GpsInstallationService
{
    /**
     * Instala un dispositivo en un vehículo y retira cualquier instalación
     * vigente que use el mismo vehículo o dispositivo.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function install(GpsDevice $device, Vehiculo $vehicle, array $attributes): GpsInstallation
    {
        $this->ensureSameEmpresa($device, $vehicle);
        $this->ensureMatchingImei($device, $attributes);

        return DB::transaction(function () use ($attributes, $device, $vehicle): GpsInstallation {
            $lockedDevice = GpsDevice::query()->lockForUpdate()->findOrFail($device->id);
            $lockedVehicle = Vehiculo::query()->lockForUpdate()->findOrFail($vehicle->id);

            $this->ensureSameEmpresa($lockedDevice, $lockedVehicle);

            GpsInstallation::query()
                ->byEmpresa($lockedDevice->empresa_id)
                ->active()
                ->where(function (Builder $query) use ($lockedDevice, $lockedVehicle): void {
                    $query->where('vehiculo_id', $lockedVehicle->id)
                        ->orWhere('gps_device_id', $lockedDevice->id);
                })
                ->lockForUpdate()
                ->get()
                ->each(fn (GpsInstallation $installation) => $this->removeWithinTransaction($installation));

            return GpsInstallation::create([
                ...Arr::only($attributes, [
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
                ]),
                'empresa_id' => $lockedDevice->empresa_id,
                'vehiculo_id' => $lockedVehicle->id,
                'gps_device_id' => $lockedDevice->id,
                'imei' => $lockedDevice->imei,
                'status' => 'installed',
                'es_activa' => true,
                'removed_at' => null,
            ]);
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function updateDevice(GpsDevice $device, array $attributes): GpsDevice
    {
        $attributes = Arr::only($attributes, ['imei', 'device_type', 'status']);

        return DB::transaction(function () use ($attributes, $device): GpsDevice {
            $lockedDevice = GpsDevice::query()->lockForUpdate()->findOrFail($device->id);
            $imeiHasChanged = array_key_exists('imei', $attributes) && $attributes['imei'] !== $lockedDevice->imei;

            if ($imeiHasChanged) {
                $activeInstallation = GpsInstallation::query()
                    ->byEmpresa($lockedDevice->empresa_id)
                    ->active()
                    ->where('gps_device_id', $lockedDevice->id)
                    ->lockForUpdate()
                    ->first();

                if ($activeInstallation !== null) {
                    throw ValidationException::withMessages([
                        'imei' => 'No se puede cambiar el IMEI de un dispositivo con una instalación GPS activa.',
                    ]);
                }
            }

            $lockedDevice->update($attributes);

            return $lockedDevice;
        });
    }

    public function suspend(GpsInstallation $installation): GpsInstallation
    {
        return DB::transaction(function () use ($installation): GpsInstallation {
            $lockedInstallation = GpsInstallation::query()->lockForUpdate()->findOrFail($installation->id);

            $lockedInstallation->update([
                'status' => 'suspended',
                'es_activa' => false,
            ]);

            return $lockedInstallation->refresh();
        });
    }

    public function remove(GpsInstallation $installation): GpsInstallation
    {
        return DB::transaction(function () use ($installation): GpsInstallation {
            $lockedInstallation = GpsInstallation::query()->lockForUpdate()->findOrFail($installation->id);

            $this->removeWithinTransaction($lockedInstallation);

            return $lockedInstallation->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function ensureMatchingImei(GpsDevice $device, array $attributes): void
    {
        if (isset($attributes['imei']) && $attributes['imei'] !== $device->imei) {
            throw ValidationException::withMessages([
                'imei' => 'El IMEI no coincide con el dispositivo GPS seleccionado.',
            ]);
        }
    }

    private function ensureSameEmpresa(GpsDevice $device, Vehiculo $vehicle): void
    {
        if ($device->empresa_id !== $vehicle->empresa_id) {
            throw new AuthorizationException('El dispositivo y el vehículo deben pertenecer a la misma empresa.');
        }
    }

    private function removeWithinTransaction(GpsInstallation $installation): void
    {
        $installation->update([
            'status' => 'removed',
            'es_activa' => false,
            'removed_at' => now(),
        ]);
    }
}
