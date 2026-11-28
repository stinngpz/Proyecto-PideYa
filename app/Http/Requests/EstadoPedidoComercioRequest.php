<?php

namespace App\Http\Requests;

use App\Helpers\FlujoPedido;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EstadoPedidoComercioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(array_keys(FlujoPedido::ACCIONES))],
            'motivo' => ['required_if:estado,Cancelado', 'nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'motivo.required_if' => 'Escribe por qué rechazas el pedido; el cliente lo verá.',
        ];
    }
}
