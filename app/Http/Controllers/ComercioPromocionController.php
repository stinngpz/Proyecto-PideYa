<?php

namespace App\Http\Controllers;

use App\Http\Requests\PromocionRequest;
use App\Models\Comercio;
use App\Models\DetallePedido;
use App\Models\Oferta;
use App\Models\OfertaProducto;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// Promociones (ofertas) que el comercio crea para sus propios productos
class ComercioPromocionController extends Controller
{
    private function comercioDe(Request $request): Comercio
    {
        return $request->user()->comercio
            ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');
    }

    public function index(Request $request)
    {
        $comercio = $this->comercioDe($request);

        $promociones = Oferta::where('id_comercio', $comercio->id_comercio)
            ->with('ofertaProductos.comercioProducto.producto')
            ->orderByDesc('fecha_inicio')
            ->get();

        $productos = $comercio->productos()->with('producto')->get()->sortBy(fn ($item) => $item->producto?->nombre);

        return view('comercio.promociones.index', compact('promociones', 'productos'));
    }

    public function store(PromocionRequest $request)
    {
        $comercio = $this->comercioDe($request);
        $datos = $request->validated();

        DB::transaction(function () use ($comercio, $datos) {
            $oferta = Oferta::create([
                'id_comercio'    => $comercio->id_comercio,
                'nombre'         => $datos['nombre'],
                'descripcion'    => $datos['descripcion'] ?? null,
                'tipo_descuento' => $datos['tipo_descuento'],
                'descuento'      => $datos['descuento'],
                'fecha_inicio'   => $datos['fecha_inicio'],
                'fecha_fin'      => $datos['fecha_fin'],
                'monto_minimo'   => $datos['monto_minimo'] ?? 0,
                'activa'         => true,
            ]);

            foreach (array_unique($datos['productos']) as $idComercioProducto) {
                OfertaProducto::create([
                    'id_oferta'            => $oferta->id_oferta,
                    'id_comercio_producto' => $idComercioProducto,
                ]);
            }
        });

        return response()->json(['mensaje' => 'Promoción creada.'], 201);
    }

    public function alternar(Request $request, int $id)
    {
        $oferta = Oferta::where('id_comercio', $this->comercioDe($request)->id_comercio)->findOrFail($id);
        $oferta->update(['activa' => !$oferta->activa]);

        return response()->json(['mensaje' => $oferta->activa ? 'Promoción reanudada.' : 'Promoción pausada.']);
    }

    public function destroy(Request $request, int $id)
    {
        $oferta = Oferta::where('id_comercio', $this->comercioDe($request)->id_comercio)->findOrFail($id);

        // Si ya se usó en un pedido, se conserva para el historial
        if (DetallePedido::where('id_oferta', $oferta->id_oferta)->exists() || $oferta->ofertasAplicadas()->exists()) {
            return response()->json(['message' => 'Esta promoción ya se usó en pedidos; pausala en lugar de eliminarla.'], 422);
        }

        DB::transaction(function () use ($oferta) {
            OfertaProducto::where('id_oferta', $oferta->id_oferta)->delete();
            $oferta->delete();
        });

        return response()->json(['mensaje' => 'Promoción eliminada.']);
    }
}
