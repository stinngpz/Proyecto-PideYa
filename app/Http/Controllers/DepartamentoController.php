<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartamentoRequest;
use App\Models\Departamento;

// Pantalla del admin "Departamentos y categorías" del catálogo global.
// Las categorías se manejan en CategoriaController dentro de la misma pantalla.
class DepartamentoController extends Controller
{
    public function index()
    {
        $departamentos = Departamento::with(['categorias' => fn ($q) => $q->withCount('productos')->orderBy('orden')->orderBy('nombre')])
            ->orderBy('orden')
            ->orderBy('nombre')
            ->get();

        return view('admin.catalogo', compact('departamentos'));
    }

    public function store(DepartamentoRequest $request)
    {
        $datos = $request->validated();
        $datos['orden'] = $datos['orden'] ?? (Departamento::max('orden') + 1);
        $datos['activo'] = $datos['activo'] ?? true;

        Departamento::create($datos);

        return response()->json(['mensaje' => 'Departamento registrado correctamente.'], 201);
    }

    public function update(DepartamentoRequest $request, Departamento $departamento)
    {
        $departamento->update($request->validated());

        return response()->json(['mensaje' => 'Departamento actualizado correctamente.']);
    }

    public function destroy(Departamento $departamento)
    {
        // La base no deja borrar un departamento que todavía tiene categorías
        if ($departamento->categorias()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: el departamento tiene categorías.'], 422);
        }

        $departamento->delete();

        return response()->json(['mensaje' => 'Departamento eliminado correctamente.']);
    }
}
