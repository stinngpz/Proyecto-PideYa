<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PromocionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $idComercio = $this->user()->comercio?->id_comercio;

        return [
            'nombre'         => ['required', 'string', 'max:100'],
            'descripcion'    => ['nullable', 'string', 'max:500'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'descuento'      => ['required', 'numeric', 'gt:0', Rule::when($this->input('tipo_descuento') === 'porcentaje', ['max:90'])],
            'fecha_inicio'   => ['required', 'date', 'after_or_equal:today'],
            'fecha_fin'      => ['required', 'date', 'after:fecha_inicio'],
            'monto_minimo'   => ['nullable', 'numeric', 'min:0'],
            // Solo productos de su propio menú
            'productos'      => ['required', 'array', 'min:1'],
            'productos.*'    => ['integer', Rule::exists('comercio_productos', 'id_comercio_producto')->where('id_comercio', $idComercio)],
        ];
    }

    public function messages(): array
    {
        return [
            'descuento.max'               => 'Un descuento por porcentaje no puede pasar del 90 %.',
            'fecha_inicio.after_or_equal' => 'La promoción no puede empezar en una fecha pasada.',
            'fecha_fin.after'             => 'La fecha de fin debe ser después de la de inicio.',
            'productos.required'          => 'Elige al menos un producto para la promoción.',
        ];
    }
}
