<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CiudadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $ciudad = $this->route('ciudad');

        return [
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('ciudades', 'nombre')->ignore($ciudad?->id_ciudad, 'id_ciudad'),
            ],
            'activo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Esa ciudad ya está registrada.',
        ];
    }
}
