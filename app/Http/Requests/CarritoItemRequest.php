<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CarritoItemRequest extends FormRequest
{
    // Invitados y clientes; comercio, repartidor y admin no compran
    public function authorize(): bool
    {
        return !$this->user() || $this->user()->rol === 'cliente';
    }

    protected function failedAuthorization()
    {
        throw new \Illuminate\Auth\Access\AuthorizationException('Solo los clientes pueden hacer pedidos.');
    }

    public function rules(): array
    {
        return [
            'id_comercio_producto' => ['required', 'integer', 'exists:comercio_productos,id_comercio_producto'],
            'cantidad'             => ['nullable', 'integer', 'min:1', 'max:50'],
            'notas'                => ['nullable', 'string', 'max:255'],
            'opciones'             => ['nullable', 'array'],
            'opciones.*'           => ['integer', 'distinct', 'exists:opciones_producto,id_opcion'],
            // true cuando el cliente acepta vaciar el carrito de otro comercio
            'reemplazar'           => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'cantidad.max' => 'Puedes pedir hasta 50 unidades de un mismo producto.',
        ];
    }
}
