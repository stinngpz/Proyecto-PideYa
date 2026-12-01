<?php

namespace App\Http\Requests;

use App\Helpers\ArchivoHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TerceraEdadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->rol === 'cliente';
    }

    // La identidad se puede escribir con guiones (0801-1960-00123); se guarda solo con números
    protected function prepareForValidation(): void
    {
        $this->merge(['dni' => preg_replace('/\D/', '', (string) $this->input('dni'))]);
    }

    public function rules(): array
    {
        return [
            'dni'              => ['required', 'digits:13', Rule::unique('usuarios', 'dni')->ignore($this->user()->id_usuario, 'id_usuario')],
            'fecha_nacimiento' => ['required', 'date', 'before_or_equal:' . now()->subYears(60)->toDateString(), 'after:1900-01-01'],
            'foto_dni'         => ArchivoHelper::reglasImagen(),
        ];
    }

    // En la identidad hondureña los dígitos 5 al 8 son el año de nacimiento
    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $anioDni = substr($this->input('dni'), 4, 4);
                $anioNacimiento = Carbon::parse($this->input('fecha_nacimiento'))->format('Y');

                if ($anioDni !== $anioNacimiento) {
                    $validator->errors()->add('dni', 'El año de tu identidad (' . $anioDni . ') no coincide con tu fecha de nacimiento.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'dni.digits'                       => 'La identidad debe tener 13 números.',
            'dni.unique'                       => 'Esa identidad ya está registrada en otra cuenta.',
            'fecha_nacimiento.before_or_equal' => 'El descuento es para personas de 60 años o más.',
            'foto_dni.required'                => 'Sube una foto de tu identidad.',
        ];
    }

    public function attributes(): array
    {
        return [
            'dni'              => 'identidad',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'foto_dni'         => 'foto de la identidad',
        ];
    }
}
