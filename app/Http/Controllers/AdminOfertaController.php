<?php

namespace App\Http\Controllers;

use App\Http\Requests\OfertaPlataformaRequest;
use App\Models\Cupon;
use App\Models\Oferta;

// Ofertas de PideYa para todos los comercios (id_comercio vacío) y cupones de descuento
class AdminOfertaController extends Controller
{
    public function index()
    {
        $ofertas = Oferta::whereNull('id_comercio')->withCount('ofertasAplicadas')->orderByDesc('fecha_inicio')->get();
        $cupones = Cupon::withCount('pagos')->orderByDesc('fecha_inicio')->get();

        return view('admin.ofertas', compact('ofertas', 'cupones'));
    }

    public function store(OfertaPlataformaRequest $request)
    {
        Oferta::create($request->validated() + [
            'id_comercio'  => null,
            'monto_minimo' => $request->input('monto_minimo') ?: 0,
            'activa'       => true,
        ]);

        return response()->json(['mensaje' => 'Oferta creada. Ya aparece en la tienda.'], 201);
    }

    public function alternar(Oferta $oferta)
    {
        abort_if($oferta->id_comercio !== null, 404);
        $oferta->update(['activa' => !$oferta->activa]);

        return response()->json(['mensaje' => $oferta->activa ? 'Oferta reactivada.' : 'Oferta pausada.']);
    }

    // Si ya se usó en pedidos no se borra: el historial y las facturas la necesitan
    public function destroy(Oferta $oferta)
    {
        abort_if($oferta->id_comercio !== null, 404);

        if ($oferta->ofertasAplicadas()->exists()) {
            $oferta->update(['activa' => false]);

            return response()->json(['mensaje' => 'La oferta ya se usó en pedidos, así que solo se pausó.']);
        }

        $oferta->delete();

        return response()->json(['mensaje' => 'Oferta eliminada.']);
    }
}
