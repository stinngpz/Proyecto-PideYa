<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TarifaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    // El select manda "" cuando se elige "General (todas las ciudades)"
    protected function prepareForValidation(): void
    {
        $this->merge([
            'id_ciudad' => $this->input('id_ciudad') ?: null,
            'distancia_maxima_km' => $this->input('distancia_maxima_km') ?: null,
            'activa' => $this->boolean('activa'),
        ]);
    }

    public function rules(): array
    {
        $tarifa = $this->route('tarifa');

        return [
            // Una sola tarifa por ciudad (y una sola general)
            'id_ciudad' => [
                'nullable',
                'integer',
                'exists:ciudades,id_ciudad',
                Rule::unique('configuracion_tarifas', 'id_ciudad')->ignore($tarifa?->id_config, 'id_config'),
            ],
            'tarifa_base'            => ['required', 'numeric', 'min:0', 'max:9999'],
            'costo_por_km'           => ['required', 'numeric', 'min:0', 'max:999'],
            'km_incluidos'           => ['required', 'numeric', 'min:0', 'max:100'],
            'distancia_maxima_km'    => ['nullable', 'numeric', 'gt:km_incluidos', 'max:200'],
            'pago_repartidor_por_km' => ['required', 'numeric', 'min:0', 'max:999'],
            'activa'                 => ['boolean'],
        ];
    }

    // "unique" no revisa los valores vacíos, así que la tarifa general se valida aparte
    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->input('id_ciudad') !== null) {
                return;
            }

            $tarifa = $this->route('tarifa');
            $yaHayGeneral = \App\Models\ConfiguracionTarifa::whereNull('id_ciudad')
                ->when($tarifa, fn ($query) => $query->where('id_config', '!=', $tarifa->id_config))
                ->exists();

            if ($yaHayGeneral) {
                $validator->errors()->add('id_ciudad', 'Ya existe una tarifa general. Edítala en la tabla.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'id_ciudad.unique'       => 'Esa ciudad ya tiene una tarifa. Edítala en la tabla.',
            'distancia_maxima_km.gt' => 'La distancia máxima debe ser mayor que los km incluidos.',
        ];
    }

    public function attributes(): array
    {
        return [
            'tarifa_base'            => 'tarifa base',
            'costo_por_km'           => 'costo por km',
            'km_incluidos'           => 'km incluidos',
            'distancia_maxima_km'    => 'distancia máxima',
            'pago_repartidor_por_km' => 'pago al repartidor por km',
        ];
    }
}
