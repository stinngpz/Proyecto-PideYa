<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EstadoPedidoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_estado'          => ['required', 'integer', 'exists:estados_pedido,id_estado'],
            'motivo_cancelacion' => ['nullable', 'string', 'max:255'],
        ];
    }
}
