<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoriaRequest;
use App\Models\Categoria;
use App\Models\Departamento;

class CategoriaController extends Controller
{
    public function index()
    {
        $categorias = Categoria::with('departamento')
            ->orderBy('orden')
            ->orderBy('nombre')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('categorias.index', compact('categorias'));
    }

    public function create()
    {
        $departamentos = Departamento::orderBy('orden')
            ->orderBy('nombre')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('categorias.create', compact('departamentos'));
    }

    public function store(CategoriaRequest $request)
    {
        $validated = $request->validated();
        $validated['orden'] = $validated['orden'] ?? 0;

        $categoria = Categoria::create($validated);

        return redirect()
            ->route('categorias.edit', $categoria)
            ->with('success', 'Categoría registrada correctamente.');
    }

    public function edit(Categoria $categoria)
    {
        $departamentos = Departamento::orderBy('orden')
            ->orderBy('nombre')
            ->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('categorias.edit', compact('categoria', 'departamentos'));
    }

    public function update(CategoriaRequest $request, Categoria $categoria)
    {
        $validated = $request->validated();
        $validated['orden'] = $validated['orden'] ?? 0;

        $categoria->update($validated);

        return redirect()
            ->route('categorias.edit', $categoria)
            ->with('success', 'Categoría actualizada correctamente.');
    }

    public function destroy(Categoria $categoria)
    {
        // La base no deja borrar una categoría que todavía tiene productos
        if ($categoria->productos()->exists()) {
            return back()->with('error', 'No se puede eliminar: la categoría tiene productos.');
        }

        $categoria->delete();

        return redirect()
            ->route('categorias.index')
            ->with('success', 'Categoría eliminada correctamente.');
    }
}
