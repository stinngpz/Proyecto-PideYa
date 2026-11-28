<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartamentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Al editar, el nombre propio no cuenta como repetido
        $departamento = $this->route('departamento');

        return [
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('departamentos', 'nombre')->ignore($departamento?->id_departamento, 'id_departamento'),
            ],
            'icono'  => ['nullable', 'string', 'max:255'],
            'orden'  => ['nullable', 'integer', 'min:0'],
            'activo' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un departamento con ese nombre.',
        ];
    }
}
