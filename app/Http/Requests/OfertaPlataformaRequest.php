<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OfertaPlataformaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // El código se guarda en mayúsculas y vacío significa que la oferta se aplica sola
    protected function prepareForValidation(): void
    {
        $codigo = trim((string) $this->input('codigo_cupon'));
        $this->merge(['codigo_cupon' => $codigo === '' ? null : mb_strtoupper($codigo)]);
    }

    public function rules(): array
    {
        return [
            'nombre'         => ['required', 'string', 'max:100'],
            'descripcion'    => ['nullable', 'string', 'max:500'],
            'codigo_cupon'   => ['nullable', 'string', 'max:50', 'alpha_num', Rule::unique('ofertas', 'codigo_cupon'), Rule::unique('cupones', 'codigo')],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'descuento'      => ['required', 'numeric', 'gt:0', Rule::when($this->input('tipo_descuento') === 'porcentaje', ['max:90'])],
            'fecha_inicio'   => ['required', 'date', 'after_or_equal:today'],
            'fecha_fin'      => ['required', 'date', 'after:fecha_inicio'],
            'monto_minimo'   => ['nullable', 'numeric', 'min:0', 'max:99999'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo_cupon.unique'         => 'Ese código ya lo usa otra oferta o un cupón.',
            'codigo_cupon.alpha_num'      => 'El código solo puede llevar letras y números, sin espacios.',
            'descuento.max'               => 'Un descuento por porcentaje no puede pasar del 90 %.',
            'fecha_inicio.after_or_equal' => 'La oferta no puede empezar en una fecha pasada.',
            'fecha_fin.after'             => 'La fecha de fin debe ser después de la de inicio.',
        ];
    }
}
