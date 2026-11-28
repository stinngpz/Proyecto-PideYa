<?php

namespace App\Http\Controllers;

use App\Http\Requests\EspecialidadRequest;
use App\Models\Especialidad;

// Categorías de comida que eligen los restaurantes (Hamburguesas, Pizza...)
class EspecialidadController extends Controller
{
    public function store(EspecialidadRequest $request)
    {
        Especialidad::create($request->validated());

        return response()->json(['mensaje' => 'Categoría registrada correctamente.'], 201);
    }

    public function update(EspecialidadRequest $request, Especialidad $especialidad)
    {
        $especialidad->update($request->validated());

        return response()->json(['mensaje' => 'Categoría actualizada correctamente.']);
    }

    public function destroy(Especialidad $especialidad)
    {
        if ($especialidad->comercios()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: hay restaurantes con esta categoría.'], 422);
        }

        $especialidad->delete();

        return response()->json(['mensaje' => 'Categoría eliminada correctamente.']);
    }
}
