<?php

namespace App\Http\Controllers;

use App\Models\MetaRepartidor;
use App\Models\Repartidor;
use Illuminate\Http\Request;

class MetaRepartidorController extends Controller
{
    public function index()
    {
        $metas = MetaRepartidor::with('repartidor')
            ->orderByDesc('id_meta')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('metas-repartidor.index', compact('metas'));
    }

    public function create()
    {
        $repartidores = Repartidor::orderByDesc('id_repartidor')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('metas-repartidor.create', compact('repartidores'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_repartidor' => ['required', 'integer', 'exists:repartidores,id_repartidor'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'meta_entregas' => ['required', 'integer', 'min:1'],
            'entregas_realizadas' => ['nullable', 'integer', 'min:0'],
            'bono' => ['nullable', 'numeric', 'min:0'],
        ]);

        $validated['entregas_realizadas'] = $validated['entregas_realizadas'] ?? 0;
        $validated['bono'] = $validated['bono'] ?? 0;

        $meta = MetaRepartidor::create($validated);

        return redirect()
            ->route('metas-repartidor.edit', $meta)
            ->with('success', 'Meta de repartidor creada correctamente.');
    }

    public function show(MetaRepartidor $metaRepartidor)
    {
        return redirect()->route('metas-repartidor.edit', $metaRepartidor);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('metas-repartidor.edit', compact('metaRepartidor'));
    }

    public function edit(MetaRepartidor $metaRepartidor)
    {
        $repartidores = Repartidor::orderByDesc('id_repartidor')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('metas-repartidor.edit', compact('metaRepartidor', 'repartidores'));
    }

    public function update(Request $request, MetaRepartidor $metaRepartidor)
    {
        $validated = $request->validate([
            'id_repartidor' => ['required', 'integer', 'exists:repartidores,id_repartidor'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'meta_entregas' => ['required', 'integer', 'min:1'],
            'entregas_realizadas' => ['required', 'integer', 'min:0'],
            'bono' => ['required', 'numeric', 'min:0'],
        ]);

        $metaRepartidor->update($validated);

        return redirect()
            ->route('metas-repartidor.edit', $metaRepartidor)
            ->with('success', 'Meta de repartidor actualizada correctamente.');
    }

    public function destroy(MetaRepartidor $metaRepartidor)
    {
        $metaRepartidor->delete();

        return redirect()
            ->route('metas-repartidor.index')
            ->with('success', 'Meta de repartidor eliminada correctamente.');
    }
}