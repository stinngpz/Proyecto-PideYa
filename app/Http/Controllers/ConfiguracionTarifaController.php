<?php

namespace App\Http\Controllers;

use App\Models\Ciudad;
use App\Models\ConfiguracionTarifa;
use Illuminate\Http\Request;

class ConfiguracionTarifaController extends Controller
{
    public function index()
    {
        $configuraciones = ConfiguracionTarifa::with('ciudad')
            ->orderByDesc('id_config')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('configuracion-tarifas.index', compact('configuraciones'));
    }

    public function create()
    {
        $ciudades = Ciudad::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('configuracion-tarifas.create', compact('ciudades'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_ciudad' => ['nullable', 'integer', 'exists:ciudades,id_ciudad'],
            'tarifa_base' => ['required', 'numeric', 'min:0'],
            'costo_por_km' => ['required', 'numeric', 'min:0'],
            'km_incluidos' => ['nullable', 'numeric', 'min:0'],
            'distancia_maxima_km' => ['nullable', 'numeric', 'min:0'],
            'pago_repartidor_por_km' => ['nullable', 'numeric', 'min:0'],
            'activa' => ['nullable', 'boolean'],
        ]);

        $validated['km_incluidos'] = $validated['km_incluidos'] ?? 0;
        $validated['pago_repartidor_por_km'] = $validated['pago_repartidor_por_km'] ?? 0;
        $validated['activa'] = $request->boolean('activa', true);

        $configuracion = ConfiguracionTarifa::create($validated);

        return redirect()
            ->route('configuracion-tarifas.edit', $configuracion)
            ->with('success', 'Configuración de tarifa creada correctamente.');
    }

    public function show(ConfiguracionTarifa $configuracionTarifa)
    {
        return redirect()->route('configuracion-tarifas.edit', $configuracionTarifa);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('configuracion-tarifas.edit', compact('configuracionTarifa'));
    }

    public function edit(ConfiguracionTarifa $configuracionTarifa)
    {
        $ciudades = Ciudad::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('configuracion-tarifas.edit', compact('configuracionTarifa', 'ciudades'));
    }

    public function update(Request $request, ConfiguracionTarifa $configuracionTarifa)
    {
        $validated = $request->validate([
            'id_ciudad' => ['nullable', 'integer', 'exists:ciudades,id_ciudad'],
            'tarifa_base' => ['required', 'numeric', 'min:0'],
            'costo_por_km' => ['required', 'numeric', 'min:0'],
            'km_incluidos' => ['nullable', 'numeric', 'min:0'],
            'distancia_maxima_km' => ['nullable', 'numeric', 'min:0'],
            'pago_repartidor_por_km' => ['nullable', 'numeric', 'min:0'],
            'activa' => ['nullable', 'boolean'],
        ]);

        $validated['km_incluidos'] = $validated['km_incluidos'] ?? 0;
        $validated['pago_repartidor_por_km'] = $validated['pago_repartidor_por_km'] ?? 0;
        $validated['activa'] = $request->boolean('activa', false);

        $configuracionTarifa->update($validated);

        return redirect()
            ->route('configuracion-tarifas.edit', $configuracionTarifa)
            ->with('success', 'Configuración de tarifa actualizada correctamente.');
    }

    public function destroy(ConfiguracionTarifa $configuracionTarifa)
    {
        $configuracionTarifa->delete();

        return redirect()
            ->route('configuracion-tarifas.index')
            ->with('success', 'Configuración de tarifa eliminada correctamente.');
    }
}