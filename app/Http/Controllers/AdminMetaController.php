<?php

namespace App\Http\Controllers;

use App\Http\Requests\MetaRepartidorRequest;
use App\Models\MetaRepartidor;
use App\Models\Repartidor;
use Illuminate\Http\Request;

// Metas semanales de entregas de los repartidores y su bono
class AdminMetaController extends Controller
{
    public function index(Request $request)
    {
        // ?semana=1 es la semana pasada, 2 la antepasada...
        $atras = min(max($request->integer('semana'), 0), 12);
        $inicio = now()->subWeeks($atras)->startOfWeek();
        $fin = $inicio->copy()->endOfWeek();

        $repartidores = Repartidor::with(['usuario', 'zona', 'metas' => fn ($q) => $q->where('fecha_inicio', '<=', $fin)->where('fecha_fin', '>=', $inicio)])
            ->where('estado_aprobacion', 'aprobado')
            ->get()
            ->map(function ($r) {
                $r->meta = $r->metas->first();
                $r->avance = $r->meta ? min(100, (int) round($r->meta->entregas_realizadas * 100 / max(1, $r->meta->meta_entregas))) : 0;

                return $r;
            })
            ->sortByDesc('avance')
            ->values();

        $conMeta = $repartidores->whereNotNull('meta');
        $cumplidas = $conMeta->filter(fn ($r) => $r->avance >= 100);

        return view('admin.metas', [
            'repartidores' => $repartidores,
            'atras'        => $atras,
            'inicio'       => $inicio,
            'fin'          => $fin,
            'conMeta'      => $conMeta->count(),
            'cumplidas'    => $cumplidas->count(),
            'bonos'        => $cumplidas->sum(fn ($r) => $r->meta->bono),
            'entregas'     => $conMeta->sum(fn ($r) => $r->meta->entregas_realizadas),
        ]);
    }

    // Se asigna para la semana en curso y arranca con las entregas que ya hizo en esa semana
    public function store(MetaRepartidorRequest $request)
    {
        $repartidor = Repartidor::findOrFail($request->integer('id_repartidor'));
        $inicio = now()->startOfWeek();
        $fin = now()->endOfWeek();

        if ($repartidor->metas()->where('fecha_inicio', '<=', $fin)->where('fecha_fin', '>=', $inicio)->exists()) {
            return response()->json(['errors' => ['id_repartidor' => ['Ese repartidor ya tiene meta esta semana; edítala en la tabla.']]], 422);
        }

        $hechas = $repartidor->asignaciones()
            ->where('estado', 'completada')
            ->whereHas('pedido', fn ($q) => $q->whereBetween('fecha_entrega', [$inicio, $fin]))
            ->count();

        $repartidor->metas()->create([
            'fecha_inicio'        => $inicio,
            'fecha_fin'           => $fin,
            'meta_entregas'       => $request->integer('meta_entregas'),
            'entregas_realizadas' => $hechas,
            'bono'                => $request->input('bono'),
        ]);

        return response()->json(['mensaje' => 'Meta asignada.']);
    }

    public function update(MetaRepartidorRequest $request, int $meta)
    {
        MetaRepartidor::findOrFail($meta)->update($request->safe()->only(['meta_entregas', 'bono']));

        return response()->json(['mensaje' => 'Meta actualizada.']);
    }

    public function destroy(int $meta)
    {
        MetaRepartidor::findOrFail($meta)->delete();

        return response()->json(['mensaje' => 'Meta eliminada.']);
    }
}
