<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComercioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $comercio = $this->route('comercio');

        // La aprobación se hace en Admin > Aprobaciones y la calificación
        // sale de los pedidos, por eso no se piden aquí.
        return [
            'id_usuario' => [
                'required',
                'integer',
                Rule::exists('usuarios', 'id_usuario')->where('rol', 'comercio'),
                Rule::unique('comercios', 'id_usuario')->ignore($comercio?->id_comercio, 'id_comercio'),
            ],
            'id_tipo_comercio'    => ['required', 'integer', 'exists:tipos_comercio,id_tipo_comercio'],
            'nombre'              => ['required', 'string', 'max:120'],
            'rtn'                 => ['required', 'digits:14'],
            'descripcion'         => ['required', 'string'],
            'logo'                => ['nullable', 'string', 'max:255'],
            'banner'              => ['nullable', 'string', 'max:255'],
            'tiempo_promedio_min' => ['nullable', 'integer', 'min:1'],
            'costo_delivery_base' => ['nullable', 'numeric', 'min:0'],
            'porcentaje_comision' => ['nullable', 'numeric', 'between:0,100'],
            'esta_activado'       => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_usuario.exists' => 'El usuario debe tener rol de comercio.',
            'id_usuario.unique' => 'Ese usuario ya tiene un comercio.',
            'rtn.digits'        => 'El RTN debe tener 14 números.',
        ];
    }
}
