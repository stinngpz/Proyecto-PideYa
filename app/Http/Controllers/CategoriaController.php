<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;

// Categorías del catálogo; se ven dentro de la pantalla "Departamentos y categorías"
class CategoriaController extends Controller
{
    public function store(CategoriaRequest $request)
    {
        $datos = $request->validated();
        $datos['orden'] = $datos['orden']
            ?? (Categoria::where('id_departamento', $datos['id_departamento'])->max('orden') + 1);

        Categoria::create($datos);

        return response()->json(['mensaje' => 'Categoría registrada correctamente.'], 201);
    }

    public function update(CategoriaRequest $request, Categoria $categoria)
    {
        $categoria->update($request->validated());

        return response()->json(['mensaje' => 'Categoría actualizada correctamente.']);
    }

    public function destroy(Categoria $categoria)
    {
        // La base no deja borrar una categoría que todavía tiene productos
        if ($categoria->productos()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la categoría tiene productos.'], 422);
        }

        $categoria->delete();

        return response()->json(['mensaje' => 'Categoría eliminada correctamente.']);
    }
}
