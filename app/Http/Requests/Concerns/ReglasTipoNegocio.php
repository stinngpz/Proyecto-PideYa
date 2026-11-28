<?php

namespace App\Http\Requests\Concerns;

use App\Models\TipoComercio;
use Illuminate\Validation\Rule;

// Reglas compartidas por el registro y el perfil del comercio:
// restaurante => elige especialidades; tienda => elige su tipo
trait ReglasTipoNegocio
{
    protected function reglasTipoNegocio(bool $obligatorio = true): array
    {
        $requerido = $obligatorio ? 'required' : 'nullable';
        $esRestaurante = $this->input('grupo') === 'restaurante';

        return [
            'grupo'            => [$requerido, Rule::in(array_keys(TipoComercio::GRUPOS))],
            'id_tipo_comercio' => [
                $requerido,
                'integer',
                Rule::exists('tipos_comercio', 'id_tipo_comercio')->where('grupo', $this->input('grupo')),
            ],
            'especialidades'   => [Rule::requiredIf($obligatorio && $esRestaurante), 'nullable', 'array', 'max:5'],
            'especialidades.*' => ['integer', 'distinct', 'exists:especialidades,id_especialidad'],
        ];
    }

    protected function mensajesTipoNegocio(): array
    {
        return [
            'grupo.required'            => 'Elige si tu negocio es un restaurante o una tienda.',
            'id_tipo_comercio.required' => 'Elige el tipo de tienda.',
            'id_tipo_comercio.exists'   => 'El tipo elegido no corresponde a ese grupo.',
            'especialidades.required'   => 'Elige al menos una categoría de comida.',
            'especialidades.max'        => 'Puedes elegir hasta 5 categorías.',
        ];
    }
}
