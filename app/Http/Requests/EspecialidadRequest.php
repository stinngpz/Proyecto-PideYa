<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EspecialidadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $especialidad = $this->route('especialidad');

        return [
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('especialidades', 'nombre')->ignore($especialidad?->id_especialidad, 'id_especialidad'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe una categoría con ese nombre.',
        ];
    }
}
