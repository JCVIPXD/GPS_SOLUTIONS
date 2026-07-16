<?php

namespace App\Http\Requests\Gps;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Ingesta de un punto GPS individual (`POST /api/gps/track`).
 *
 * La pertenencia de `device_id` a la empresa del usuario autenticado se
 * valida en el controller (GpsTrackController), no aqui: esta clase solo
 * valida forma/rango de los datos.
 */
class StoreGpsPointRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // `gps_devices.id` es un entero autoincremental (ver migracion).
            'device_id' => ['required', 'integer', 'exists:gps_devices,id'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'speed' => ['nullable', 'numeric', 'max:300'],
            'accuracy' => ['required', 'numeric', 'max:500'],
            'heading' => ['nullable', 'numeric', 'between:0,360'],
            'altitude' => ['nullable', 'numeric'],
            'timestamp' => ['nullable', 'date', 'before_or_equal:now'],
            'source' => ['required', 'in:simulator,web_geolocation,hardware_gps,mqtt'],
            'vehicle_id' => ['nullable', 'string', 'max:50'],
        ];
    }
}
