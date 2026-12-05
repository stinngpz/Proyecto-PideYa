<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpcionProductoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'precio_adicional' => $this->input('precio_adicional') ?: 0,
            'esta_disponible'  => $this->boolean('esta_disponible', $this->isMethod('post')),
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre'           => ['required', 'string', 'max:120'],
            'precio_adicional' => ['numeric', 'between:0,9999'],
            'esta_disponible'  => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.required'          => 'Escribe el nombre de la opción, por ejemplo "Queso extra".',
            'precio_adicional.between' => 'El precio extra debe estar entre L 0 y L 9,999.',
        ];
    }
}
