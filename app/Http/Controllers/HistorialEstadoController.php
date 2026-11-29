<?php

namespace App\Http\Controllers;

use App\Models\EstadoPedido;
use App\Models\HistorialEstado;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Http\Request;

class HistorialEstadoController extends Controller
{
    public function index()
    {
        $historiales = HistorialEstado::with(['pedido', 'estadoAnterior', 'nuevoEstado', 'usuario'])
            ->orderByDesc('id_historial')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('historial-estado.index', compact('historiales'));
    }

    public function create()
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $estados = EstadoPedido::orderBy('orden')->get();
        $usuarios = User::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('historial-estado.create', compact('pedidos', 'estados', 'usuarios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'estado_anterior' => ['nullable', 'integer', 'exists:estados_pedido,id_estado'],
            'nuevo_estado' => ['required', 'integer', 'exists:estados_pedido,id_estado'],
            'id_usuario' => ['nullable', 'integer', 'exists:usuarios,id_usuario'],
            'fecha_cambio' => ['nullable', 'date'],
        ]);

        $validated['fecha_cambio'] = $validated['fecha_cambio'] ?? now();

        $historial = HistorialEstado::create($validated);

        return redirect()
            ->route('historial-estado.edit', $historial)
            ->with('success', 'Historial de estado registrado correctamente.');
    }

    public function show(HistorialEstado $historialEstado)
    {
        return redirect()->route('historial-estado.edit', $historialEstado);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('historial-estado.edit', compact('historialEstado'));
    }

    public function edit(HistorialEstado $historialEstado)
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $estados = EstadoPedido::orderBy('orden')->get();
        $usuarios = User::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('historial-estado.edit', compact('historialEstado', 'pedidos', 'estados', 'usuarios'));
    }

    public function update(Request $request, HistorialEstado $historialEstado)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'estado_anterior' => ['nullable', 'integer', 'exists:estados_pedido,id_estado'],
            'nuevo_estado' => ['required', 'integer', 'exists:estados_pedido,id_estado'],
            'id_usuario' => ['nullable', 'integer', 'exists:usuarios,id_usuario'],
            'fecha_cambio' => ['nullable', 'date'],
        ]);

        $validated['fecha_cambio'] = $validated['fecha_cambio'] ?? $historialEstado->fecha_cambio;

        $historialEstado->update($validated);

        return redirect()
            ->route('historial-estado.edit', $historialEstado)
            ->with('success', 'Historial de estado actualizado correctamente.');
    }

    public function destroy(HistorialEstado $historialEstado)
    {
        $historialEstado->delete();

        return redirect()
            ->route('historial-estado.index')
            ->with('success', 'Registro de historial eliminado correctamente.');
    }
}