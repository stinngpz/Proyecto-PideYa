<?php

namespace App\Http\Requests;

use App\Helpers\ArchivoHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            // el catálogo es uno solo: no se repite el nombre
            'nombre'       => ['required', 'string', 'max:120', Rule::unique('productos', 'nombre')->ignore($this->route('producto')?->id_producto, 'id_producto')],
            'descripcion'  => ['nullable', 'string', 'max:500'],
            'foto'         => ArchivoHelper::reglasImagen(false),
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ese producto ya existe en el catálogo.',
        ];
    }
}
