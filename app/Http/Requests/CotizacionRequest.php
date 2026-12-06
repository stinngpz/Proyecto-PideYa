<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CotizacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_direccion' => ['required', 'integer'],
            'propina' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'cupon' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'propina.max' => 'La propina máxima es de L 500.00.',
        ];
    }
}
