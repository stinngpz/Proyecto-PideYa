<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstadoPedidoRequest;
use App\Models\EstadoPedido;
use App\Models\HistorialEstado;
use App\Models\Pedido;
use Illuminate\Support\Facades\DB;

// Los pedidos nacen cuando el cliente paga su carrito, con los montos
// calculados por el sistema. Aquí solo se consultan y se cambia su estado.
class PedidoController extends Controller
{
    public function index()
    {
        $pedidos = Pedido::with(['cliente', 'comercio', 'sucursal', 'estado'])
            ->orderByDesc('id_pedido')
            ->paginate(15);

        // cambiar el nombre de la vista index si es necesario
        // return view('pedidos.index', compact('pedidos'));
    }

    public function show(Pedido $pedido)
    {
        // Productos del pedido con sus opciones, y el historial de estados
        $pedido->load(['cliente', 'comercio', 'sucursal', 'estado', 'detalles.opciones', 'historialEstados']);
        $estados = EstadoPedido::orderBy('orden')->get();

        // cambiar el nombre de esta vista tambien si es necesario
        // return view('pedidos.show', compact('pedido', 'estados'));
    }

    public function cambiarEstado(EstadoPedidoRequest $request, Pedido $pedido)
    {
        $nuevoEstado = (int) $request->id_estado;

        if ($nuevoEstado === $pedido->id_estado) {
            return back()->with('error', 'El pedido ya está en ese estado.');
        }

        // Se actualiza el pedido y se guarda el cambio en el historial a la vez
        DB::transaction(function () use ($request, $pedido, $nuevoEstado) {
            HistorialEstado::create([
                'id_pedido'       => $pedido->id_pedido,
                'estado_anterior' => $pedido->id_estado,
                'nuevo_estado'    => $nuevoEstado,
                'id_usuario'      => auth()->id(),
                'fecha_cambio'    => now(),
            ]);

            $pedido->update([
                'id_estado'          => $nuevoEstado,
                'motivo_cancelacion' => $request->motivo_cancelacion,
            ]);
        });

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('success', 'Estado del pedido actualizado correctamente.');
    }
}
