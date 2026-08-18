<?php

namespace App\Http\Requests\Gps;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreGpsInstallationRequest extends FormRequest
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
            'gps_device_id' => ['required', 'integer'],
            'vehiculo_id' => ['required', 'integer'],
            'sim' => ['nullable', 'string', 'max:50'],
            'operador' => ['nullable', 'string', 'max:80'],
            'tecnologia' => ['nullable', 'string', 'max:50'],
            'fecha_instalacion' => ['required', 'date'],
            'tipo_vigencia' => ['nullable', 'string', 'max:30'],
            'periodo_meses' => ['nullable', 'integer', 'min:1'],
            'fecha_vencimiento' => ['required', 'date', 'after_or_equal:fecha_instalacion'],
            'precio_instalacion' => ['nullable', 'numeric', 'min:0'],
            'precio_renovacion' => ['nullable', 'numeric', 'min:0'],
            'monto_mensual' => ['nullable', 'numeric', 'min:0'],
            'monto_anual' => ['nullable', 'numeric', 'min:0'],
            'descuento' => ['nullable', 'numeric', 'min:0'],
            'cortesia' => ['nullable', 'numeric', 'min:0'],
            'tipo_contrato' => ['nullable', 'string', 'max:80'],
            'observaciones_comerciales' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
