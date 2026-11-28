<?php

namespace App\Http\Controllers;

use App\Models\GrupoOpcion;
use App\Models\OpcionProducto;
use Illuminate\Http\Request;

class OpcionProductoController extends Controller
{
    public function index()
    {
        $opcionesProducto = OpcionProducto::with('grupo')
            ->orderByDesc('id_opcion')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('opciones-producto.index', compact('opcionesProducto'));
    }

    public function create()
    {
        $grupos = GrupoOpcion::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('opciones-producto.create', compact('grupos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_grupo' => ['required', 'integer', 'exists:grupos_opciones,id_grupo'],
            'nombre' => ['required', 'string', 'max:120'],
            'precio_adicional' => ['nullable', 'numeric', 'min:0'],
            'esta_disponible' => ['nullable', 'boolean'],
        ]);

        $validated['precio_adicional'] = $validated['precio_adicional'] ?? 0;
        $validated['esta_disponible'] = $request->boolean('esta_disponible', true);

        $opcionProducto = OpcionProducto::create($validated);

        return redirect()
            ->route('opciones-producto.edit', $opcionProducto)
            ->with('success', 'Opción de producto creada correctamente.');
    }

    public function show(OpcionProducto $opcionProducto)
    {
        return redirect()->route('opciones-producto.edit', $opcionProducto);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('opciones-producto.edit', compact('opcionProducto'));
    }

    public function edit(OpcionProducto $opcionProducto)
    {
        $grupos = GrupoOpcion::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('opciones-producto.edit', compact('opcionProducto', 'grupos'));
    }

    public function update(Request $request, OpcionProducto $opcionProducto)
    {
        $validated = $request->validate([
            'id_grupo' => ['required', 'integer', 'exists:grupos_opciones,id_grupo'],
            'nombre' => ['required', 'string', 'max:120'],
            'precio_adicional' => ['required', 'numeric', 'min:0'],
            'esta_disponible' => ['nullable', 'boolean'],
        ]);

        $validated['esta_disponible'] = $request->boolean('esta_disponible', false);

        $opcionProducto->update($validated);

        return redirect()
            ->route('opciones-producto.edit', $opcionProducto)
            ->with('success', 'Opción de producto actualizada correctamente.');
    }

    public function destroy(OpcionProducto $opcionProducto)
    {
        $opcionProducto->delete();

        return redirect()
            ->route('opciones-producto.index')
            ->with('success', 'Opción de producto eliminada correctamente.');
    }
}