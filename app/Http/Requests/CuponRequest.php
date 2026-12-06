<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CuponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['codigo' => mb_strtoupper(trim((string) $this->input('codigo')))]);
    }

    public function rules(): array
    {
        return [
            'codigo'         => ['required', 'string', 'max:50', 'alpha_num', Rule::unique('cupones', 'codigo'), Rule::unique('ofertas', 'codigo_cupon')],
            'descripcion'    => ['nullable', 'string', 'max:255'],
            'tipo_descuento' => ['required', Rule::in(['porcentaje', 'monto'])],
            'valor'          => ['required', 'numeric', 'gt:0', Rule::when($this->input('tipo_descuento') === 'porcentaje', ['max:90'])],
            'monto_minimo'   => ['nullable', 'numeric', 'min:0', 'max:99999'],
            'limite_usos'    => ['nullable', 'integer', 'between:1,100000'],
            'fecha_inicio'   => ['required', 'date', 'after_or_equal:today'],
            'fecha_fin'      => ['required', 'date', 'after:fecha_inicio'],
        ];
    }

    public function messages(): array
    {
        return [
            'codigo.unique'               => 'Ese código ya existe en otro cupón u oferta.',
            'codigo.alpha_num'            => 'El código solo puede llevar letras y números, sin espacios.',
            'valor.max'                   => 'Un descuento por porcentaje no puede pasar del 90 %.',
            'fecha_inicio.after_or_equal' => 'El cupón no puede empezar en una fecha pasada.',
            'fecha_fin.after'             => 'La fecha de fin debe ser después de la de inicio.',
        ];
    }
}
