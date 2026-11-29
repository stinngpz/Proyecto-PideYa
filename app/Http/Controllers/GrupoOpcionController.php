<?php

namespace App\Http\Controllers;

use App\Models\ComercioProducto;
use App\Models\GrupoOpcion;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GrupoOpcionController extends Controller
{
    public function index()
    {
        $gruposOpciones = GrupoOpcion::with(['comercioProducto', 'opciones'])
            ->orderByDesc('id_grupo')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('grupos-opciones.index', compact('gruposOpciones'));
    }

    public function create()
    {
        $comercioProductos = ComercioProducto::orderByDesc('id_comercio_producto')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('grupos-opciones.create', compact('comercioProductos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_comercio_producto' => ['required', 'integer', 'exists:comercio_productos,id_comercio_producto'],
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['nullable', 'string', Rule::in(['unica', 'multiple'])],
            'obligatorio' => ['nullable', 'boolean'],
            'max_opciones' => ['nullable', 'integer', 'min:1', 'max:255'],
        ]);

        $validated['tipo'] = $validated['tipo'] ?? 'unica';
        $validated['obligatorio'] = $request->boolean('obligatorio', false);

        $grupoOpcion = GrupoOpcion::create($validated);

        return redirect()
            ->route('grupos-opciones.edit', $grupoOpcion)
            ->with('success', 'Grupo de opciones creado correctamente.');
    }

    public function show(GrupoOpcion $grupoOpcion)
    {
        return redirect()->route('grupos-opciones.edit', $grupoOpcion);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('grupos-opciones.edit', compact('grupoOpcion'));
    }

    public function edit(GrupoOpcion $grupoOpcion)
    {
        $grupoOpcion->load('opciones');
        $comercioProductos = ComercioProducto::orderByDesc('id_comercio_producto')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('grupos-opciones.edit', compact('grupoOpcion', 'comercioProductos'));
    }

    public function update(Request $request, GrupoOpcion $grupoOpcion)
    {
        $validated = $request->validate([
            'id_comercio_producto' => ['required', 'integer', 'exists:comercio_productos,id_comercio_producto'],
            'nombre' => ['required', 'string', 'max:120'],
            'tipo' => ['required', 'string', Rule::in(['unica', 'multiple'])],
            'obligatorio' => ['nullable', 'boolean'],
            'max_opciones' => ['nullable', 'integer', 'min:1', 'max:255'],
        ]);

        $validated['obligatorio'] = $request->boolean('obligatorio', false);

        $grupoOpcion->update($validated);

        return redirect()
            ->route('grupos-opciones.edit', $grupoOpcion)
            ->with('success', 'Grupo de opciones actualizado correctamente.');
    }

    public function destroy(GrupoOpcion $grupoOpcion)
    {
        $grupoOpcion->delete();

        return redirect()
            ->route('grupos-opciones.index')
            ->with('success', 'Grupo de opciones eliminado correctamente.');
    }
}