<?php

namespace App\Http\Requests;

use App\Helpers\ArchivoHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SolicitudRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'dni'              => ['required', 'digits:13', 'unique:repartidores,dni'],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:-18 years'],
            'id_zona'          => ['required', 'integer', 'exists:zonas,id_zona'],
            'tipo_vehiculo'    => ['required', Rule::in(['moto', 'carro', 'camioneta'])],
            'placa'            => ['required', 'string', 'max:15', 'unique:vehiculos,placa'],
            'marca'            => ['nullable', 'string', 'max:50'],
            'modelo'           => ['nullable', 'string', 'max:50'],
            'foto_dni'         => ArchivoHelper::reglasImagen(),
            'foto_licencia'    => ArchivoHelper::reglasImagen(),
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_nacimiento.before_or_equal' => 'Debes ser mayor de 18 años para ser repartidor.',
            'foto_dni.mimes'          => 'La foto del DNI debe ser JPG, PNG o WEBP.',
            'foto_dni.mimetypes'      => 'La foto del DNI debe ser JPG, PNG o WEBP.',
            'foto_dni.max'            => 'La foto del DNI no puede pesar más de 2 MB.',
            'foto_licencia.mimes'     => 'La foto de la licencia debe ser JPG, PNG o WEBP.',
            'foto_licencia.mimetypes' => 'La foto de la licencia debe ser JPG, PNG o WEBP.',
            'foto_licencia.max'       => 'La foto de la licencia no puede pesar más de 2 MB.',
        ];
    }
}
