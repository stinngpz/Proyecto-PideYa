<?php

namespace App\Http\Requests;

use App\Helpers\ArchivoHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class MenuProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // "catalogo": usa un producto que ya existe; "nuevo": lo crea en el catálogo
            'modo'         => ['required', Rule::in(['catalogo', 'nuevo'])],
            'id_producto'  => ['required_if:modo,catalogo', 'nullable', 'integer', Rule::exists('productos', 'id_producto')->where('activo', true)],
            'nombre'       => ['required_if:modo,nuevo', 'nullable', 'string', 'max:120'],
            'id_categoria' => ['required_if:modo,nuevo', 'nullable', 'integer', 'exists:categorias,id_categoria'],
            'descripcion'  => ['nullable', 'string', 'max:500'],
            'precio'       => ['required', 'numeric', 'between:1,99999'],
            'stock'        => ['nullable', 'integer', 'min:0', 'max:99999'],
            'foto'         => ArchivoHelper::reglasImagen(false),
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $comercio = $this->user()->comercio;

            if ($this->input('modo') === 'catalogo' && $comercio
                && $comercio->productos()->where('id_producto', $this->input('id_producto'))->exists()) {
                $validator->errors()->add('id_producto', 'Ese producto ya está en tu menú.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'id_producto.required_if'  => 'Elige un producto del catálogo.',
            'nombre.required_if'       => 'Escribe el nombre del producto nuevo.',
            'id_categoria.required_if' => 'Elige la categoría del producto nuevo.',
            'precio.between'           => 'El precio debe estar entre L 1 y L 99,999.',
            'foto.mimes'               => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.mimetypes'           => 'La foto debe ser JPG, PNG o WEBP.',
            'foto.max'                 => 'La foto no puede pesar más de 2 MB.',
        ];
    }
}
