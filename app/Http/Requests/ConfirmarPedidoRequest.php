<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfirmarPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_direccion' => ['required', 'integer'],
            'instrucciones' => ['nullable', 'string', 'max:255'],
            'metodo_pago' => ['required', Rule::in(['simulado'])],
            'propina' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'cupon' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'instrucciones.max' => 'Las instrucciones de entrega pueden tener hasta 255 caracteres.',
            'propina.max' => 'La propina máxima es de L 500.00.',
        ];
    }
}
