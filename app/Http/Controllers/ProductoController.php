<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Http\Request;

class ProductoController extends Controller
{
    public function index()
    {
        $productos = Producto::with('categoria')
            ->orderByDesc('id_producto')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('productos.index', compact('productos'));
    }

    public function create()
    {
        $categorias = Categoria::orderBy('nombre')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('productos.create', compact('categorias'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
            'foto' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $validated['activo'] = $validated['activo'] ?? true;

        $producto = Producto::create($validated);

        return redirect()
            ->route('productos.edit', $producto)
            ->with('success', 'Producto creado correctamente.');
    }

    public function show(Producto $producto)
    {
        return redirect()->route('productos.edit', $producto);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('productos.edit', compact('producto'));
    }

    public function edit(Producto $producto)
    {
        $categorias = Categoria::orderBy('nombre')
            ->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('productos.edit', compact('producto', 'categorias'));
    }

    public function update(Request $request, Producto $producto)
    {
        $validated = $request->validate([
            'id_categoria' => ['required', 'integer', 'exists:categorias,id_categoria'],
            'nombre' => ['required', 'string', 'max:120'],
            'descripcion' => ['nullable', 'string'],
            'foto' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
        ]);

        $validated['activo'] = $validated['activo'] ?? $producto->activo;

        $producto->update($validated);

        return redirect()
            ->route('productos.edit', $producto)
            ->with('success', 'Producto actualizado correctamente.');
    }

    public function destroy(Producto $producto)
    {
        $producto->delete();

        return redirect()
            ->route('productos.index')
            ->with('success', 'Producto eliminado correctamente.');
    }
}