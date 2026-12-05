<?php

namespace App\Http\Controllers;

use App\Http\Requests\OpcionProductoRequest;
use App\Models\DetallePedidoOpcion;
use App\Models\GrupoOpcion;
use App\Models\OpcionProducto;
use Illuminate\Http\Request;

// Opciones dentro de un grupo de extras (por ejemplo "Queso extra +L 15")
class ComercioOpcionController extends Controller
{
    public function store(OpcionProductoRequest $request, int $extra)
    {
        $this->grupoDe($request, $extra)->opciones()->create($request->validated());

        return response()->json(['mensaje' => 'Opción agregada.']);
    }

    public function update(OpcionProductoRequest $request, int $opcion)
    {
        $this->opcionDe($request, $opcion)->update($request->validated());

        return response()->json(['mensaje' => 'Opción actualizada.']);
    }

    public function destroy(Request $request, int $opcion)
    {
        $item = $this->opcionDe($request, $opcion);

        // Las facturas viejas la siguen mostrando, así que solo se oculta
        if (DetallePedidoOpcion::where('id_opcion', $item->id_opcion)->exists()) {
            $item->update(['esta_disponible' => false]);

            return response()->json(['mensaje' => 'La opción ya está en pedidos anteriores, así que solo se desactivó.']);
        }

        $item->delete();

        return response()->json(['mensaje' => 'Opción eliminada.']);
    }

    private function grupoDe(Request $request, int $id): GrupoOpcion
    {
        $comercio = $request->user()->comercio ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');

        return GrupoOpcion::whereHas('comercioProducto', fn ($q) => $q->where('id_comercio', $comercio->id_comercio))
            ->findOrFail($id);
    }

    private function opcionDe(Request $request, int $id): OpcionProducto
    {
        $comercio = $request->user()->comercio ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');

        return OpcionProducto::whereHas('grupo.comercioProducto', fn ($q) => $q->where('id_comercio', $comercio->id_comercio))
            ->findOrFail($id);
    }
}
