<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MetaRepartidorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Solo al crear: a quién se le asigna
            'id_repartidor' => [Rule::requiredIf($this->isMethod('post')), 'integer',
                Rule::exists('repartidores', 'id_repartidor')->where('estado_aprobacion', 'aprobado')],
            'meta_entregas' => ['required', 'integer', 'between:1,500'],
            'bono'          => ['required', 'numeric', 'between:0,99999'],
        ];
    }

    public function messages(): array
    {
        return [
            'id_repartidor.exists'  => 'Elige un repartidor aprobado.',
            'meta_entregas.between' => 'La meta debe estar entre 1 y 500 entregas.',
            'bono.between'          => 'El bono debe estar entre L 0 y L 99,999.',
        ];
    }
}
