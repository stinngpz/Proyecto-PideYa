<?php

namespace App\Http\Controllers;

use App\Models\CarritoItem;
use App\Models\CarritoItemOpcion;
use App\Models\OpcionProducto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CarritoItemOpcionController extends Controller
{
    public function index()
    {
        $opciones = CarritoItemOpcion::with(['carritoItem', 'opcionProducto'])
            ->latest('created_at')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('carrito-item-opciones.index', compact('opciones'));
    }

    public function create()
    {
        $carritoItems = CarritoItem::with(['carrito', 'comercioProducto'])
            ->orderByDesc('id_item')
            ->get();

        $opcionesProducto = OpcionProducto::orderBy('nombre')
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('carrito-item-opciones.create', compact('carritoItems', 'opcionesProducto'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_carrito_item' => ['required', 'integer', 'exists:carrito_items,id_item'],
            'id_opcion' => [
                'required',
                'integer',
                'exists:opciones_producto,id_opcion',
                Rule::unique('carrito_item_opciones', 'id_opcion')->where(
                    fn ($query) => $query->where('id_carrito_item', $request->input('id_carrito_item'))
                ),
            ],
        ]);

        CarritoItemOpcion::create($validated);

        return redirect()
            ->route('carrito-item-opciones.index')
            ->with('success', 'Opción agregada al ítem del carrito correctamente.');
    }

    public function destroy(int $idCarritoItem, int $idOpcion)
    {
        CarritoItemOpcion::where('id_carrito_item', $idCarritoItem)
            ->where('id_opcion', $idOpcion)
            ->delete();

        return redirect()
            ->route('carrito-item-opciones.index')
            ->with('success', 'Opción eliminada del ítem del carrito correctamente.');
    }
}