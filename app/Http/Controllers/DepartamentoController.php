<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartamentoRequest;
use App\Models\Departamento;

class DepartamentoController extends Controller
{
    public function index()
    {
        $departamentos = Departamento::orderBy('orden')
            ->orderBy('nombre')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('departamentos.index', compact('departamentos'));
    }

    public function create()
    {
        // cambiar el nombre de esta vista tambien si es necesario
        // return view('departamentos.create');
    }

    public function store(DepartamentoRequest $request)
    {
        $validated = $request->validated();
        $validated['orden'] = $validated['orden'] ?? 0;
        $validated['activo'] = $validated['activo'] ?? true;

        $departamento = Departamento::create($validated);

        return redirect()
            ->route('departamentos.edit', $departamento)
            ->with('success', 'Departamento registrado correctamente.');
    }

    public function show(Departamento $departamento)
    {
        return redirect()->route('departamentos.edit', $departamento);
    }

    public function edit(Departamento $departamento)
    {
        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('departamentos.edit', compact('departamento'));
    }

    public function update(DepartamentoRequest $request, Departamento $departamento)
    {
        $validated = $request->validated();
        $validated['orden'] = $validated['orden'] ?? 0;
        $validated['activo'] = $validated['activo'] ?? $departamento->activo;

        $departamento->update($validated);

        return redirect()
            ->route('departamentos.edit', $departamento)
            ->with('success', 'Departamento actualizado correctamente.');
    }

    public function destroy(Departamento $departamento)
    {
        // La base no deja borrar un departamento que todavía tiene categorías
        if ($departamento->categorias()->exists()) {
            return back()->with('error', 'No se puede eliminar: el departamento tiene categorías.');
        }

        $departamento->delete();

        return redirect()
            ->route('departamentos.index')
            ->with('success', 'Departamento eliminado correctamente.');
    }
}
