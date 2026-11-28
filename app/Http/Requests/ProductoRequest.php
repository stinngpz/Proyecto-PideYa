<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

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
            'nombre'       => ['required', 'string', 'max:120'],
            'descripcion'  => ['nullable', 'string', 'max:500'],
        ];
    }
}
