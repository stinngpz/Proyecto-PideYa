<?php

namespace App\Http\Controllers;

use App\Http\Requests\ComercioProductoRequest;
use App\Models\Comercio;
use App\Models\ComercioProducto;
use App\Models\Producto;

class ComercioProductoController extends Controller
{
    public function index()
    {
        $comercioProductos = ComercioProducto::with(['comercio', 'producto'])
            ->orderByDesc('id_comercio_producto')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('comercio_productos.index', compact('comercioProductos'));
    }

    public function create()
    {
        $comercios = Comercio::orderBy('nombre')->get();
        $productos = Producto::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('comercio_productos.create', compact('comercios', 'productos'));
    }

    public function store(ComercioProductoRequest $request)
    {
        $validated = $request->validated();
        $validated['esta_disponible'] = $validated['esta_disponible'] ?? true;

        $comercioProducto = ComercioProducto::create($validated);

        return redirect()
            ->route('comercio-productos.edit', $comercioProducto)
            ->with('success', 'Producto asignado al comercio correctamente.');
    }

    public function show(ComercioProducto $comercioProducto)
    {
        return redirect()->route('comercio-productos.edit', $comercioProducto);
    }

    public function edit(ComercioProducto $comercioProducto)
    {
        $comercios = Comercio::orderBy('nombre')->get();
        $productos = Producto::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('comercio_productos.edit', compact('comercioProducto', 'comercios', 'productos'));
    }

    public function update(ComercioProductoRequest $request, ComercioProducto $comercioProducto)
    {
        $validated = $request->validated();
        $validated['esta_disponible'] = $validated['esta_disponible'] ?? $comercioProducto->esta_disponible;

        $comercioProducto->update($validated);

        return redirect()
            ->route('comercio-productos.edit', $comercioProducto)
            ->with('success', 'Producto del comercio actualizado correctamente.');
    }

    public function destroy(ComercioProducto $comercioProducto)
    {
        // Si ya se vendió, se marca como no disponible para no perder los pedidos
        if ($comercioProducto->detallesPedido()->exists()) {
            return back()->with('error', 'No se puede eliminar: el producto ya está en pedidos. Márcalo como no disponible.');
        }

        $comercioProducto->delete();

        return redirect()
            ->route('comercio-productos.index')
            ->with('success', 'Producto eliminado del comercio correctamente.');
    }
}
