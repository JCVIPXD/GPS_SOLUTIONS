<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

class UpdateVehiculoRequest extends StoreVehiculoRequest
{
    public function rules(): array
    {
        $rules = parent::rules();
        $empresaId = (int) $this->user()->empresa_id;
        $vehicleId = (int) $this->route('id');

        $rules['placa'] = [
            'required',
            'string',
            'max:15',
            'regex:/^[A-Za-z0-9-]+$/',
            Rule::unique('vehiculos', 'placa')
                ->where(fn ($query) => $query->where('empresa_id', $empresaId))
                ->ignore($vehicleId),
        ];

        return $rules;
    }
}
