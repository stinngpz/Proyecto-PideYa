<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UbicacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'latitud' => ['required', 'numeric', 'between:12.9,16.6'],
            'longitud' => ['required', 'numeric', 'between:-89.5,-83.0'],
        ];
    }

    public function messages(): array
    {
        return [
            'latitud.between' => 'La ubicación está fuera de Honduras.',
            'longitud.between' => 'La ubicación está fuera de Honduras.',
        ];
    }
}
