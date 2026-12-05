<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GrupoOpcionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // Un checkbox sin marcar no se envía, así que se toma como "no"
    protected function prepareForValidation(): void
    {
        $this->merge(['obligatorio' => $this->boolean('obligatorio')]);
    }

    public function rules(): array
    {
        return [
            'nombre'       => ['required', 'string', 'max:120'],
            'tipo'         => ['required', Rule::in(['unica', 'multiple'])],
            'obligatorio'  => ['boolean'],
            'max_opciones' => ['nullable', 'integer', 'between:1,20'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'      => 'Ponle un nombre al grupo, por ejemplo "Término de la carne".',
            'max_opciones.between' => 'El máximo de opciones debe estar entre 1 y 20.',
        ];
    }

    // En "una sola opción" el máximo siempre es 1
    public function datos(): array
    {
        $datos = $this->validated();
        if ($datos['tipo'] === 'unica') {
            $datos['max_opciones'] = null;
        }

        return $datos;
    }
}
