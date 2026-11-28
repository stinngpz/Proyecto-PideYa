<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ComercioProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $comercioProducto = $this->route('comercioProducto');

        return [
            'id_comercio' => ['required', 'integer', 'exists:comercios,id_comercio'],
            // Un comercio no puede tener el mismo producto dos veces
            'id_producto' => [
                'required',
                'integer',
                'exists:productos,id_producto',
                Rule::unique('comercio_productos', 'id_producto')
                    ->where(fn ($query) => $query->where('id_comercio', $this->input('id_comercio')))
                    ->ignore($comercioProducto?->id_comercio_producto, 'id_comercio_producto'),
            ],
            'precio'          => ['required', 'numeric', 'min:0'],
            'foto'            => ['nullable', 'string', 'max:255'],
            'esta_disponible' => ['nullable', 'boolean'],
            'stock'           => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_producto.unique' => 'Ese comercio ya tiene este producto.',
        ];
    }
}
