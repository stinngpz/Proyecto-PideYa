<?php

namespace App\Http\Controllers;

use App\Models\AsignacionPedido;
use App\Models\Pedido;
use App\Models\Repartidor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AsignacionPedidoController extends Controller
{
    public function index()
    {
        $asignaciones = AsignacionPedido::with(['pedido', 'repartidor', 'usuarioAsigna'])
            ->orderByDesc('id_asignacion')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('asignaciones-pedido.index', compact('asignaciones'));
    }

    public function create()
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $repartidores = Repartidor::orderByDesc('id_repartidor')->get();
        $usuarios = User::orderBy('nombre')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('asignaciones-pedido.create', compact('pedidos', 'repartidores', 'usuarios'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'id_repartidor' => ['required', 'integer', 'exists:repartidores,id_repartidor'],
            'id_usuario_asigna' => ['nullable', 'integer', 'exists:usuarios,id_usuario'],
            'estado' => ['nullable', 'string', Rule::in(['asignada', 'aceptada', 'rechazada', 'cancelada', 'completada'])],
            'fecha_asignacion' => ['nullable', 'date'],
            'fecha_respuesta' => ['nullable', 'date'],
            'motivo_rechazo' => ['nullable', 'string', 'max:255'],
        ]);

        $validated['estado'] = $validated['estado'] ?? 'asignada';
        $validated['fecha_asignacion'] = $validated['fecha_asignacion'] ?? now();

        $asignacion = AsignacionPedido::create($validated);

        return redirect()
            ->route('asignaciones-pedido.edit', $asignacion)
            ->with('success', 'Asignación registrada correctamente.');
    }

    public function show(AsignacionPedido $asignacionPedido)
    {
        return redirect()->route('asignaciones-pedido.edit', $asignacionPedido);

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('asignaciones-pedido.edit', compact('asignacionPedido'));
    }

    public function edit(AsignacionPedido $asignacionPedido)
    {
        $pedidos = Pedido::orderByDesc('id_pedido')->get();
        $repartidores = Repartidor::orderByDesc('id_repartidor')->get();
        $usuarios = User::orderBy('nombre')->get();

        // cambiar esta vista tambien fijarse en el nombre y descomentar
        // return view('asignaciones-pedido.edit', compact('asignacionPedido', 'pedidos', 'repartidores', 'usuarios'));
    }

    public function update(Request $request, AsignacionPedido $asignacionPedido)
    {
        $validated = $request->validate([
            'id_pedido' => ['required', 'integer', 'exists:pedidos,id_pedido'],
            'id_repartidor' => ['required', 'integer', 'exists:repartidores,id_repartidor'],
            'id_usuario_asigna' => ['nullable', 'integer', 'exists:usuarios,id_usuario'],
            'estado' => ['required', 'string', Rule::in(['asignada', 'aceptada', 'rechazada', 'cancelada', 'completada'])],
            'fecha_asignacion' => ['nullable', 'date'],
            'fecha_respuesta' => ['nullable', 'date'],
            'motivo_rechazo' => ['nullable', 'string', 'max:255'],
        ]);

        $asignacionPedido->update($validated);

        return redirect()
            ->route('asignaciones-pedido.edit', $asignacionPedido)
            ->with('success', 'Asignación actualizada correctamente.');
    }

    public function destroy(AsignacionPedido $asignacionPedido)
    {
        $asignacionPedido->delete();

        return redirect()
            ->route('asignaciones-pedido.index')
            ->with('success', 'Asignación eliminada correctamente.');
    }
}