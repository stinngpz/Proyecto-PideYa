<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoriaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $categoria = $this->route('categoria');

        return [
            'id_departamento' => ['required', 'integer', 'exists:departamentos,id_departamento'],
            // El nombre no se repite dentro del mismo departamento
            'nombre' => [
                'required',
                'string',
                'max:120',
                Rule::unique('categorias', 'nombre')
                    ->where(fn ($query) => $query->where('id_departamento', $this->input('id_departamento')))
                    ->ignore($categoria?->id_categoria, 'id_categoria'),
            ],
            'orden' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Ese departamento ya tiene una categoría con ese nombre.',
        ];
    }
}
