<?php

namespace App\Http\Requests;

use App\Helpers\ArchivoHelper;
use App\Http\Requests\Concerns\ReglasTipoNegocio;
use Illuminate\Foundation\Http\FormRequest;

class ConfiguracionComercioRequest extends FormRequest
{
    use ReglasTipoNegocio;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre'              => ['required', 'string', 'max:120'],
            'descripcion'         => ['required', 'string', 'max:500'],
            'tiempo_promedio_min' => ['required', 'integer', 'between:5,180'],
            'costo_delivery_base' => ['required', 'numeric', 'between:0,500'],
            'logo'                => ArchivoHelper::reglasImagen(false),
            'banner'              => ArchivoHelper::reglasImagen(false),
        ] + $this->reglasTipoNegocio();
    }

    public function messages(): array
    {
        return [
            'tiempo_promedio_min.between' => 'El tiempo de entrega debe estar entre 5 y 180 minutos.',
            'costo_delivery_base.between' => 'El costo de envío debe estar entre L 0 y L 500.',
            'logo.mimes'                  => 'El logo debe ser JPG, PNG o WEBP.',
            'logo.mimetypes'              => 'El logo debe ser JPG, PNG o WEBP.',
            'logo.max'                    => 'El logo no puede pesar más de 2 MB.',
            'banner.mimes'                => 'La portada debe ser JPG, PNG o WEBP.',
            'banner.mimetypes'            => 'La portada debe ser JPG, PNG o WEBP.',
            'banner.max'                  => 'La portada no puede pesar más de 2 MB.',
            'descripcion.required'        => 'Escribe una descripción de tu negocio.',
        ] + $this->mensajesTipoNegocio();
    }
}
