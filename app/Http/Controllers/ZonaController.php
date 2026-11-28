<?php

namespace App\Http\Controllers;

use App\Models\Ciudad;
use App\Models\Zona;
use Illuminate\Http\Request;

class ZonaController extends Controller
{
    public function index()
    {
        $zonas = Zona::with('ciudad')
            ->orderBy('nombre')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('zonas.index', compact('zonas'));
    }

    public function create()
    {
        $ciudades = Ciudad::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('zonas.create', compact('ciudades'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'id_ciudad' => ['required', 'integer', 'exists:ciudades,id_ciudad'],
        ]);

        $zona = Zona::create($validated);

        return redirect()
            ->route('zonas.edit', $zona)
            ->with('success', 'Zona creada correctamente.');
    }

    public function show(Zona $zona)
    {
        return redirect()->route('zonas.edit', $zona);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('zonas.edit', compact('zona'));
    }

    public function edit(Zona $zona)
    {
        $ciudades = Ciudad::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('zonas.edit', compact('zona', 'ciudades'));
    }

    public function update(Request $request, Zona $zona)
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:80'],
            'id_ciudad' => ['required', 'integer', 'exists:ciudades,id_ciudad'],
        ]);

        $zona->update($validated);

        return redirect()
            ->route('zonas.edit', $zona)
            ->with('success', 'Zona actualizada correctamente.');
    }

    public function destroy(Zona $zona)
    {
        $zona->delete();

        return redirect()
            ->route('zonas.index')
            ->with('success', 'Zona eliminada correctamente.');
    }
}
