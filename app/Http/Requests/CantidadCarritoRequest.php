<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CantidadCarritoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'cantidad' => ['required', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'cantidad.max' => 'Puedes pedir hasta 50 unidades de un producto.',
        ];
    }
}
