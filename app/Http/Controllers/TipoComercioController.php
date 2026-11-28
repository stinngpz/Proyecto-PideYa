<?php

namespace App\Http\Controllers;

use App\Models\TipoComercio;
use Illuminate\Http\Request;

class TipoComercioController extends Controller
{
    public function index()
    {
        $tiposComercio = TipoComercio::orderBy('nombre')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('tipos-comercio.index', compact('tiposComercio'));
    }

    public function create()
    {
        // cambiar el nombre de esta vista tambien si es necesario
        // return view('tipos-comercio.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'icono' => ['required', 'string', 'max:120'],
        ]);

        $tipoComercio = TipoComercio::create($validated);

        return redirect()
            ->route('tipos-comercio.edit', $tipoComercio)
            ->with('success', 'Tipo de comercio creado correctamente.');
    }

    public function show(TipoComercio $tipoComercio)
    {
        return redirect()->route('tipos-comercio.edit', $tipoComercio);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('tipos-comercio.edit', compact('tipoComercio'));
    }

    public function edit(TipoComercio $tipoComercio)
    {
        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('tipos-comercio.edit', compact('tipoComercio'));
    }

    public function update(Request $request, TipoComercio $tipoComercio)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'icono' => ['required', 'string', 'max:120'],
        ]);

        $tipoComercio->update($validated);

        return redirect()
            ->route('tipos-comercio.edit', $tipoComercio)
            ->with('success', 'Tipo de comercio actualizado correctamente.');
    }

    public function destroy(TipoComercio $tipoComercio)
    {
        $tipoComercio->delete();

        return redirect()
            ->route('tipos-comercio.index')
            ->with('success', 'Tipo de comercio eliminado correctamente.');
    }
}