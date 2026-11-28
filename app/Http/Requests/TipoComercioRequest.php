<?php

namespace App\Http\Requests;

use App\Models\TipoComercio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TipoComercioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tipo = $this->route('tipo');

        return [
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('tipos_comercio', 'nombre')->ignore($tipo?->id_tipo_comercio, 'id_tipo_comercio'),
            ],
            // Solo se aceptan los íconos de la lista del modelo
            'icono' => ['required', Rule::in(array_keys(TipoComercio::ICONOS))],
            'grupo' => ['required', Rule::in(array_keys(TipoComercio::GRUPOS))],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ya existe un tipo de comercio con ese nombre.',
            'icono.in'      => 'Elige un ícono de la lista.',
        ];
    }
}
