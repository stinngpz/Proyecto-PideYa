<?php

namespace App\Http\Requests;

use App\Models\HorarioSucursal;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class HorarioSucursalRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $reglas = ['dias' => ['nullable', 'array']];

        foreach (array_keys(HorarioSucursal::DIAS) as $dia) {
            $reglas["dias.$dia.abierto"]  = ['nullable', 'boolean'];
            $reglas["dias.$dia.apertura"] = ["required_if_accepted:dias.$dia.abierto", 'nullable', 'date_format:H:i'];
            $reglas["dias.$dia.cierre"]   = ["required_if_accepted:dias.$dia.abierto", 'nullable', 'date_format:H:i'];
        }

        return $reglas;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            foreach (HorarioSucursal::DIAS as $dia => $nombre) {
                $datos = $this->input("dias.$dia", []);

                if (!empty($datos['abierto']) && ($datos['apertura'] ?? null) === ($datos['cierre'] ?? null)) {
                    $validator->errors()->add("dias.$dia", "El $nombre la hora de apertura y de cierre no pueden ser iguales.");
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'dias.*.apertura.required_if_accepted' => 'Indica la hora de apertura de cada día abierto.',
            'dias.*.cierre.required_if_accepted'   => 'Indica la hora de cierre de cada día abierto.',
            'dias.*.apertura.date_format'          => 'La hora de apertura no es válida.',
            'dias.*.cierre.date_format'            => 'La hora de cierre no es válida.',
        ];
    }
}
