<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ZonaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $zona = $this->route('zona');

        return [
            'id_ciudad' => ['required', 'integer', 'exists:ciudades,id_ciudad'],
            // No se repite el nombre dentro de la misma ciudad
            'nombre' => [
                'required',
                'string',
                'max:80',
                Rule::unique('zonas', 'nombre')
                    ->where(fn ($query) => $query->where('id_ciudad', $this->input('id_ciudad')))
                    ->ignore($zona?->id_zona, 'id_zona'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre.unique' => 'Esa ciudad ya tiene una zona con ese nombre.',
        ];
    }
}
