<?php

namespace App\Http\Requests;

use App\Helpers\ArchivoHelper;
use Illuminate\Foundation\Http\FormRequest;

class DocumentosComercioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $comercio = $this->user()->comercio;

        return [
            // Si ya subió el documento antes, puede dejar el campo vacío
            'documento_rtn'       => ArchivoHelper::reglasImagen(!$comercio?->documento_rtn),
            'documento_identidad' => ArchivoHelper::reglasImagen(!$comercio?->documento_identidad),
            'terminos'            => $comercio?->terminos_aceptados_at ? ['nullable'] : ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'documento_rtn.required'        => 'Sube la constancia de RTN del negocio.',
            'documento_rtn.mimes'           => 'La constancia de RTN debe ser JPG, PNG o WEBP.',
            'documento_rtn.mimetypes'       => 'La constancia de RTN debe ser JPG, PNG o WEBP.',
            'documento_rtn.max'             => 'La constancia de RTN no puede pesar más de 2 MB.',
            'documento_identidad.required'  => 'Sube la identidad del propietario.',
            'documento_identidad.mimes'     => 'La identidad debe ser JPG, PNG o WEBP.',
            'documento_identidad.mimetypes' => 'La identidad debe ser JPG, PNG o WEBP.',
            'documento_identidad.max'       => 'La identidad no puede pesar más de 2 MB.',
            'terminos.accepted'             => 'Debes aceptar los términos y condiciones para comercios.',
        ];
    }
}
