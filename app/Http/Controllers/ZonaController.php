<?php

namespace App\Http\Controllers;

use App\Http\Requests\ZonaRequest;
use App\Models\Ciudad;
use App\Models\Zona;
use Illuminate\Http\Request;

class ZonaController extends Controller
{
    public function index(Request $request)
    {
        $ciudades = Ciudad::withCount('zonas')->orderBy('nombre')->get();

        $zonas = Zona::with('ciudad')
            ->withCount(['sucursales', 'direcciones', 'repartidores'])
            ->when($request->filled('ciudad'), fn ($query) => $query->where('id_ciudad', $request->ciudad))
            ->orderBy('id_ciudad')
            ->orderBy('nombre')
            ->paginate(20)
            ->withQueryString();

        return view('admin.zonas', compact('ciudades', 'zonas'));
    }

    public function store(ZonaRequest $request)
    {
        Zona::create($request->validated());

        return response()->json(['mensaje' => 'Zona registrada correctamente.'], 201);
    }

    public function update(ZonaRequest $request, Zona $zona)
    {
        $zona->update($request->validated());

        return response()->json(['mensaje' => 'Zona actualizada correctamente.']);
    }

    public function destroy(Zona $zona)
    {
        // La base no deja borrar una zona que ya usan sucursales, direcciones o repartidores
        if ($zona->sucursales()->exists() || $zona->direcciones()->exists() || $zona->repartidores()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la zona ya está en uso.'], 422);
        }

        $zona->delete();

        return response()->json(['mensaje' => 'Zona eliminada correctamente.']);
    }
}
