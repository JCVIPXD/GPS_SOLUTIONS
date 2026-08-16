<?php

namespace App\Http\Requests\Gps;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateGpsDeviceRequest extends FormRequest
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
            'imei' => [
                'required',
                'string',
                'min:1',
                'max:30',
                'regex:/\\S/',
                Rule::unique('gps_devices', 'imei')
                    ->where('empresa_id', $this->user()?->empresa_id)
                    ->ignore($this->route('device')),
            ],
            'device_type' => ['required', 'in:mobile,hardware_gps,mqtt,simulator'],
            'status' => ['required', 'in:active,inactive,offline'],
        ];
    }
}
