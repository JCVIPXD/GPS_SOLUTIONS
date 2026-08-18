<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClienteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<int, mixed>|string>
     */
    public function rules(): array
    {
        return [
            'tipo_documento' => ['required', Rule::in(['DNI', 'RUC', 'CE', 'PASAPORTE'])],
            'numero_documento' => [
                'required', 'string', 'min:6', 'max:20', 'regex:/^[A-Za-z0-9-]+$/',
                Rule::unique('clientes', 'numero_documento')
                    ->where('empresa_id', $this->user()->empresa_id)
                    ->ignore((int) $this->route('cliente')),
            ],
            'razon_social' => ['required', 'string', 'max:160'],
            'nombre_comercial' => ['nullable', 'string', 'max:160'],
            'direccion' => ['nullable', 'string', 'max:200'],
            'telefono' => ['nullable', 'string', 'max:30'],
            'correo' => ['nullable', 'email', 'max:120'],
            'contacto_pagos' => ['nullable', 'string', 'max:120'],
            'estado' => ['required', Rule::in(['activo', 'moroso', 'suspendido', 'inactivo'])],
        ];
    }
}
