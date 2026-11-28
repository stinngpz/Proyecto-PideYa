<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CaiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'numero_cai' => strtoupper(trim((string) $this->input('numero_cai'))),
        ]);
    }

    public function rules(): array
    {
        return [
            'id_comercio'          => ['required', 'integer', 'exists:comercios,id_comercio'],
            // Formato del SAR: 6 grupos hexadecimales, el último de 2 (XXXXXX-XXXXXX-XXXXXX-XXXXXX-XXXXXX-XX)
            'numero_cai'           => ['required', 'regex:/^[A-F0-9]{6}(-[A-F0-9]{6}){4}-[A-F0-9]{2}$/', 'unique:cai,numero_cai'],
            'establecimiento'      => ['required', 'digits:3'],
            'punto_emision'        => ['required', 'digits:3'],
            'rango_inicial'        => ['required', 'integer', 'min:1', 'max:99999999'],
            'rango_final'          => ['required', 'integer', 'gt:rango_inicial', 'max:99999999'],
            'fecha_limite_emision' => ['required', 'date', 'after:today'],
        ];
    }

    public function messages(): array
    {
        return [
            'numero_cai.regex'           => 'El CAI debe tener el formato XXXXXX-XXXXXX-XXXXXX-XXXXXX-XXXXXX-XX.',
            'numero_cai.unique'          => 'Ese CAI ya está registrado.',
            'rango_final.gt'             => 'El rango final debe ser mayor que el inicial.',
            'fecha_limite_emision.after' => 'La fecha límite de emisión debe ser posterior a hoy.',
        ];
    }

    public function attributes(): array
    {
        return [
            'id_comercio'          => 'comercio',
            'numero_cai'           => 'CAI',
            'punto_emision'        => 'punto de emisión',
            'rango_inicial'        => 'rango inicial',
            'rango_final'          => 'rango final',
            'fecha_limite_emision' => 'fecha límite de emisión',
        ];
    }
}
