<?php

namespace App\Http\Requests\Gps;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class GenerateGpsReportRequest extends FormRequest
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
            'analysis_id' => ['required', 'string', 'exists:gps_analyses,id'],
            'format' => ['required', 'in:pdf,csv,excel'],
        ];
    }
}
