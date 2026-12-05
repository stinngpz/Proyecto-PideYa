<?php

namespace App\Http\Controllers;

use App\Http\Requests\GrupoOpcionRequest;
use App\Models\ComercioProducto;
use App\Models\DetallePedidoOpcion;
use App\Models\GrupoOpcion;
use Illuminate\Http\Request;

// Grupos de extras de un producto del menú (término de cocción, ingredientes extra, salsas...)
class ComercioExtraController extends Controller
{
    public function index(Request $request, int $menu)
    {
        $item = $this->productoDe($request, $menu);
        $item->load(['producto', 'grupos' => fn ($q) => $q->orderBy('id_grupo'), 'grupos.opciones' => fn ($q) => $q->orderBy('id_opcion')]);

        return view('comercio.menu.extras', compact('item'));
    }

    public function store(GrupoOpcionRequest $request, int $menu)
    {
        $item = $this->productoDe($request, $menu);
        $item->grupos()->create($request->datos());

        return response()->json(['mensaje' => 'Grupo creado. Ahora agrégale sus opciones.']);
    }

    public function update(GrupoOpcionRequest $request, int $extra)
    {
        $this->grupoDe($request, $extra)->update($request->datos());

        return response()->json(['mensaje' => 'Grupo actualizado.']);
    }

    public function destroy(Request $request, int $extra)
    {
        $grupo = $this->grupoDe($request, $extra);

        // Si sus opciones ya salieron en pedidos no se borra: el historial y las facturas las necesitan
        if (DetallePedidoOpcion::whereIn('id_opcion', $grupo->opciones()->pluck('id_opcion'))->exists()) {
            return response()->json(['errors' => ['grupo' => [
                'Este grupo ya aparece en pedidos anteriores. Desactiva sus opciones para que el cliente no las vea.',
            ]]], 422);
        }

        $grupo->delete();

        return response()->json(['mensaje' => 'Grupo eliminado.']);
    }

    // Solo productos del menú de este comercio
    private function productoDe(Request $request, int $id): ComercioProducto
    {
        $comercio = $request->user()->comercio ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');

        return $comercio->productos()->findOrFail($id);
    }

    private function grupoDe(Request $request, int $id): GrupoOpcion
    {
        $comercio = $request->user()->comercio ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');

        return GrupoOpcion::whereHas('comercioProducto', fn ($q) => $q->where('id_comercio', $comercio->id_comercio))
            ->findOrFail($id);
    }
}
