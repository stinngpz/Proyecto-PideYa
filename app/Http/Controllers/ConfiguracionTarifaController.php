<?php

namespace App\Http\Controllers;

use App\Http\Requests\TarifaRequest;
use App\Models\Ciudad;
use App\Models\ConfiguracionTarifa;

class ConfiguracionTarifaController extends Controller
{
    public function index()
    {
        $ciudades = Ciudad::orderBy('nombre')->get();

        // Primero la general (sin ciudad) y luego las de cada ciudad
        $tarifas = ConfiguracionTarifa::with('ciudad')
            ->orderByRaw('id_ciudad is not null')
            ->orderBy('id_ciudad')
            ->get();

        return view('admin.tarifas', compact('ciudades', 'tarifas'));
    }

    public function store(TarifaRequest $request)
    {
        ConfiguracionTarifa::create($request->validated());

        return response()->json(['mensaje' => 'Tarifa registrada correctamente.'], 201);
    }

    public function update(TarifaRequest $request, ConfiguracionTarifa $tarifa)
    {
        $tarifa->update($request->validated());

        return response()->json(['mensaje' => 'Tarifa actualizada correctamente.']);
    }

    public function destroy(ConfiguracionTarifa $tarifa)
    {
        $tarifa->delete();

        return response()->json(['mensaje' => 'Tarifa eliminada correctamente.']);
    }
}
