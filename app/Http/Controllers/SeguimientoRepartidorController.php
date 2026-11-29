<?php

namespace App\Http\Controllers;

use App\Models\AsignacionPedido;
use App\Models\SeguimientoRepartidor;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SeguimientoRepartidorController extends Controller
{
    public function index()
    {
        $seguimientos = SeguimientoRepartidor::with('asignacion')
            ->orderByDesc('id_seguimiento_repartidor')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('seguimiento-repartidor.index', compact('seguimientos'));
    }

    public function create()
    {
        $asignaciones = AsignacionPedido::orderByDesc('id_asignacion')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('seguimiento-repartidor.create', compact('asignaciones'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_asignacion' => ['required', 'integer', 'exists:asignaciones_pedido,id_asignacion'],
            'evento' => ['nullable', 'string', Rule::in(['ubicacion', 'retiro_comercio', 'entrega_cliente'])],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'nota' => ['nullable', 'string', 'max:255'],
            'registrado_en' => ['nullable', 'date'],
        ]);

        $validated['evento'] = $validated['evento'] ?? 'ubicacion';
        $validated['registrado_en'] = $validated['registrado_en'] ?? now();

        $seguimiento = SeguimientoRepartidor::create($validated);

        return redirect()
            ->route('seguimiento-repartidor.edit', $seguimiento)
            ->with('success', 'Seguimiento registrado correctamente.');
    }

    public function show(SeguimientoRepartidor $seguimientoRepartidor)
    {
        return redirect()->route('seguimiento-repartidor.edit', $seguimientoRepartidor);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('seguimiento-repartidor.edit', compact('seguimientoRepartidor'));
    }

    public function edit(SeguimientoRepartidor $seguimientoRepartidor)
    {
        $asignaciones = AsignacionPedido::orderByDesc('id_asignacion')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('seguimiento-repartidor.edit', compact('seguimientoRepartidor', 'asignaciones'));
    }

    public function update(Request $request, SeguimientoRepartidor $seguimientoRepartidor)
    {
        $validated = $request->validate([
            'id_asignacion' => ['required', 'integer', 'exists:asignaciones_pedido,id_asignacion'],
            'evento' => ['required', 'string', Rule::in(['ubicacion', 'retiro_comercio', 'entrega_cliente'])],
            'latitud' => ['required', 'numeric', 'between:-90,90'],
            'longitud' => ['required', 'numeric', 'between:-180,180'],
            'nota' => ['nullable', 'string', 'max:255'],
            'registrado_en' => ['nullable', 'date'],
        ]);

        $validated['registrado_en'] = $validated['registrado_en'] ?? $seguimientoRepartidor->registrado_en;

        $seguimientoRepartidor->update($validated);

        return redirect()
            ->route('seguimiento-repartidor.edit', $seguimientoRepartidor)
            ->with('success', 'Seguimiento actualizado correctamente.');
    }

    public function destroy(SeguimientoRepartidor $seguimientoRepartidor)
    {
        $seguimientoRepartidor->delete();

        return redirect()
            ->route('seguimiento-repartidor.index')
            ->with('success', 'Seguimiento eliminado correctamente.');
    }
}