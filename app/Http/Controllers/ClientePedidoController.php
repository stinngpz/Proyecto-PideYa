<?php

namespace App\Http\Controllers;

use App\Models\Pedido;
use Illuminate\Http\Request;

class ClientePedidoController extends Controller
{
    private function pedidoDe(Request $request, int $id): Pedido
    {
        return Pedido::where('id_cliente', $request->user()->id_usuario)->findOrFail($id);
    }

    public function index(Request $request)
    {
        $pedidos = Pedido::where('id_cliente', $request->user()->id_usuario)
            ->with(['estado', 'comercio'])
            ->withCount('detalles')
            ->orderByDesc('fecha_creacion')
            ->paginate(10);

        return view('cliente.pedidos.index', ['pedidos' => $pedidos]);
    }

    public function show(Request $request, int $id)
    {
        $pedido = $this->pedidoDe($request, $id)->load(['detalles.opciones', 'historialEstados.estadoNuevo']);

        return view('cliente.pedidos.show', [
            'pedido'      => $pedido,
            'seguimiento' => $pedido->seguimiento(),
        ]);
    }

    public function seguimiento(Request $request, int $id)
    {
        return response()->json($this->pedidoDe($request, $id)->seguimiento());
    }
}
