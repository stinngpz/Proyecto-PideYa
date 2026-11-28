<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MenuProductoActualizarRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'precio' => ['required', 'numeric', 'between:1,99999'],
            'stock'  => ['nullable', 'integer', 'min:0', 'max:99999'],
        ];
    }

    public function messages(): array
    {
        return [
            'precio.between' => 'El precio debe estar entre L 1 y L 99,999.',
        ];
    }
}
