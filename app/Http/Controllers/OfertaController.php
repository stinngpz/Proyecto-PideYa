<?php

namespace App\Http\Controllers;

use App\Models\Oferta;
use Illuminate\Http\Request;

// Supervisión de las promociones que crean los comercios.
// El admin no las edita; solo puede pausarlas si incumplen las políticas.
class OfertaController extends Controller
{
    public function index(Request $request)
    {
        $ofertas = Oferta::whereNotNull('id_comercio')
            ->with(['comercio', 'ofertaProductos.comercioProducto.producto'])
            ->when($request->filled('buscar'), fn ($q) => $q->where('nombre', 'like', '%' . $request->buscar . '%'))
            ->when($request->input('estado') === 'activas', fn ($q) => $q->where('activa', true)->where('fecha_fin', '>=', now()))
            ->when($request->input('estado') === 'pausadas', fn ($q) => $q->where('activa', false))
            ->when($request->input('estado') === 'vencidas', fn ($q) => $q->where('fecha_fin', '<', now()))
            ->orderByDesc('fecha_inicio')
            ->paginate(20)
            ->withQueryString();

        return view('admin.promociones', compact('ofertas'));
    }

    public function alternar(Oferta $oferta)
    {
        $oferta->update(['activa' => !$oferta->activa]);

        return response()->json(['mensaje' => $oferta->activa ? 'Promoción reactivada.' : 'Promoción pausada por el administrador.']);
    }
}
