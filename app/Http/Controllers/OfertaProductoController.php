<?php

namespace App\Http\Controllers;

use App\Models\ComercioProducto;
use App\Models\Oferta;
use App\Models\OfertaProducto;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OfertaProductoController extends Controller
{
    public function index()
    {
        $ofertaProductos = OfertaProducto::with(['oferta', 'comercioProducto'])
            ->latest('created_at')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('oferta-productos.index', compact('ofertaProductos'));
    }

    public function create()
    {
        $ofertas = Oferta::orderByDesc('id_oferta')
            ->get();

        $comercioProductos = ComercioProducto::with(['comercio', 'producto'])
            ->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('oferta-productos.create', compact('ofertas', 'comercioProductos'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_oferta' => ['required', 'integer', 'exists:ofertas,id_oferta'],
            'id_comercio_producto' => [
                'required',
                'integer',
                'exists:comercio_productos,id_comercio_producto',
                Rule::unique('oferta_productos', 'id_comercio_producto')->where(
                    fn ($query) => $query->where('id_oferta', $request->input('id_oferta'))
                ),
            ],
        ]);

        OfertaProducto::create($validated);

        return redirect()
            ->route('oferta-productos.index')
            ->with('success', 'Producto asociado a la oferta correctamente.');
    }

    public function destroy(int $idOferta, int $idComercioProducto)
    {
        OfertaProducto::where('id_oferta', $idOferta)
            ->where('id_comercio_producto', $idComercioProducto)
            ->delete();

        return redirect()
            ->route('oferta-productos.index')
            ->with('success', 'Producto desvinculado de la oferta correctamente.');
    }
}
