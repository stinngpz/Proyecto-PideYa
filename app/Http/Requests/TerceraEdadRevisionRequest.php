<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TerceraEdadRevisionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(['aprobado', 'rechazado'])],
            'motivo' => ['required_if:estado,rechazado', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required_if' => 'Escribe el motivo del rechazo para que el cliente sepa qué corregir.',
        ];
    }
}
