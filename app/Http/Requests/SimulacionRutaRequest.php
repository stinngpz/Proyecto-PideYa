<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SimulacionRutaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'puntos' => ['required', 'array', 'min:2', 'max:300'],
            'puntos.*.lat' => ['required', 'numeric', 'between:12.9,16.6'],
            'puntos.*.lng' => ['required', 'numeric', 'between:-89.5,-83.0'],
            'segundos' => ['required', 'integer', 'min:10', 'max:600'],
            'km' => ['required', 'numeric', 'min:0'],
            'min' => ['required', 'numeric', 'min:0'],
        ];
    }
}
