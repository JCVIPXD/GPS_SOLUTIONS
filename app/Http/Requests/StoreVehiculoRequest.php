<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehiculoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $empresaId = (int) $this->user()->empresa_id;

        return [
            'cliente_id' => ['required', 'integer', Rule::exists('clientes', 'id')->where(fn ($query) => $query->where('empresa_id', $empresaId)->whereNull('deleted_at'))],
            'placa' => ['required', 'string', 'max:15', 'regex:/^[A-Za-z0-9-]+$/', Rule::unique('vehiculos', 'placa')->where(fn ($query) => $query->where('empresa_id', $empresaId))],
            'marca' => ['required', 'string', 'max:80'],
            'modelo' => ['required', 'string', 'max:80'],
            'anio' => ['nullable', 'integer', 'min:1900', 'max:'.(now()->year + 1)],
            'color' => ['nullable', 'string', 'max:40'],
            'vin' => ['nullable', 'string', 'max:40'],
            'motor' => ['nullable', 'string', 'max:40'],
            'estado_servicio' => ['required', Rule::in(['activo', 'por_vencer', 'vencido', 'moroso', 'suspendido', 'congelado', 'baja_definitiva'])],
            'tiene_videovigilancia' => ['boolean'],
        ];
    }
}
