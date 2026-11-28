<?php

namespace App\Http\Controllers;

use App\Models\Carrito;
use App\Models\CarritoItem;
use App\Models\ComercioProducto;
use App\Models\Oferta;
use Illuminate\Http\Request;

class CarritoItemController extends Controller
{
    public function index()
    {
        $items = CarritoItem::with(['carrito', 'comercio', 'comercioProducto', 'oferta', 'opciones'])
            ->latest('id_item')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('carrito-items.index', compact('items'));
    }

    public function create()
    {
        $carritos = Carrito::with(['cliente', 'comercio'])
            ->orderByDesc('id_carrito')
            ->get();

        $comercioProductos = ComercioProducto::with(['comercio', 'producto'])
            ->get();

        $ofertas = Oferta::orderByDesc('id_oferta')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('carrito-items.create', compact('carritos', 'comercioProductos', 'ofertas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_carrito' => ['required', 'integer', 'exists:carritos,id_carrito'],
            'id_comercio' => ['required', 'integer', 'exists:comercios,id_comercio'],
            'id_comercio_producto' => ['required', 'integer', 'exists:comercio_productos,id_comercio_producto'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'id_oferta' => ['nullable', 'integer', 'exists:ofertas,id_oferta'],
            'notas_comercio' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['cantidad'] = $validated['cantidad'] ?? 1;

        $item = CarritoItem::create($validated);

        return redirect()
            ->route('carrito-items.edit', $item)
            ->with('success', 'Ítem agregado al carrito correctamente.');
    }

    public function edit(CarritoItem $carritoItem)
    {
        $carritos = Carrito::with(['cliente', 'comercio'])
            ->orderByDesc('id_carrito')
            ->get();

        $comercioProductos = ComercioProducto::with(['comercio', 'producto'])
            ->get();

        $ofertas = Oferta::orderByDesc('id_oferta')
            ->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('carrito-items.edit', compact('carritoItem', 'carritos', 'comercioProductos', 'ofertas'));
    }

    public function update(Request $request, CarritoItem $carritoItem)
    {
        $validated = $request->validate([
            'id_carrito' => ['required', 'integer', 'exists:carritos,id_carrito'],
            'id_comercio' => ['required', 'integer', 'exists:comercios,id_comercio'],
            'id_comercio_producto' => ['required', 'integer', 'exists:comercio_productos,id_comercio_producto'],
            'cantidad' => ['nullable', 'integer', 'min:1', 'max:65535'],
            'id_oferta' => ['nullable', 'integer', 'exists:ofertas,id_oferta'],
            'notas_comercio' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['cantidad'] = $validated['cantidad'] ?? 1;

        $carritoItem->update($validated);

        return redirect()
            ->route('carrito-items.edit', $carritoItem)
            ->with('success', 'Ítem del carrito actualizado correctamente.');
    }

    public function destroy(CarritoItem $carritoItem)
    {
        $carritoItem->delete();

        return redirect()
            ->route('carrito-items.index')
            ->with('success', 'Ítem eliminado del carrito correctamente.');
    }
}