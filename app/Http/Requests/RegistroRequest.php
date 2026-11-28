<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ReglasTipoNegocio;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegistroRequest extends FormRequest
{
    use ReglasTipoNegocio;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $esComercio = $this->input('rol') === 'comercio';

        $reglas = [
            'nombre'           => ['required', 'string', 'max:80'],
            'apellido'         => ['required', 'string', 'max:80'],
            'correo'           => ['required', 'email', 'max:150', 'unique:usuarios,correo'],
            'telefono'         => ['required', 'digits:8'],
            'password'         => ['required', 'string', 'min:8', 'confirmed'],
            'rol'              => ['required', Rule::in(['cliente', 'comercio', 'repartidor'])],
            'nombre_negocio'   => [Rule::requiredIf($esComercio), 'nullable', 'string', 'max:120'],
            'rtn'              => [Rule::requiredIf($esComercio), 'nullable', 'digits:14'],
            'terminos'         => ['accepted_if:rol,comercio'],
        ];

        // Los datos del tipo de negocio solo se piden si la cuenta es de comercio
        return $esComercio ? $reglas + $this->reglasTipoNegocio() : $reglas;
    }

    public function messages(): array
    {
        return [
            'terminos.accepted_if' => 'Debes aceptar los términos y condiciones para comercios.',
        ] + $this->mensajesTipoNegocio();
    }
}