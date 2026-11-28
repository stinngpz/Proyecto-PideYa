<?php

namespace App\Http\Controllers;

use App\Http\Requests\EstadoPedidoRequest;
use App\Models\Comercio;
use App\Models\Comision;
use App\Models\EstadoPedido;
use App\Models\Factura;
use App\Models\HistorialEstado;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

// Los pedidos nacen cuando el cliente paga su carrito, con los montos
// calculados por el sistema. Aquí solo se consultan y se cambia su estado.
class PedidoController extends Controller
{
    public function index(Request $request)
    {
        $pedidos = Pedido::with(['cliente', 'comercio', 'sucursal', 'estado'])
            ->when($request->filled('estado'), fn ($q) => $q->where('id_estado', $request->estado))
            ->when($request->filled('comercio'), fn ($q) => $q->where('id_comercio', $request->comercio))
            ->when($request->filled('buscar'), fn ($q) => $q->where('id_pedido', (int) ltrim($request->buscar, '#')))
            ->orderByDesc('id_pedido')
            ->paginate(15)
            ->withQueryString();

        return view('admin.pedidos.index', [
            'pedidos'   => $pedidos,
            'estados'   => EstadoPedido::orderBy('orden')->get(),
            'comercios' => Comercio::orderBy('nombre')->get(['id_comercio', 'nombre']),
        ]);
    }

    public function show(Pedido $pedido)
    {
        // Productos del pedido con sus opciones, y el historial de estados
        $pedido->load(['cliente', 'comercio', 'sucursal', 'estado', 'detalles.opciones', 'historialEstados.estadoNuevo', 'historialEstados.usuario', 'comision', 'facturas']);
        $estados = EstadoPedido::orderBy('orden')->get();

        return view('admin.pedidos.show', compact('pedido', 'estados'));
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

        $mensaje = 'Estado del pedido actualizado correctamente.';

        // Al entregarse, se registra la comisión de PideYa y el pedido se factura con el CAI de su comercio
        if (EstadoPedido::find($nuevoEstado)?->nombre === 'Entregado') {
            Comision::registrar($pedido);

            try {
                $factura = Factura::emitir($pedido);
                $mensaje .= ' Se emitió la factura ' . $factura->numeroFormateado() . '.';
            } catch (RuntimeException $e) {
                // El pedido queda entregado; la factura se puede emitir luego desde Facturación SAR
                return redirect()
                    ->route('pedidos.show', $pedido)
                    ->with('success', $mensaje)
                    ->with('error', 'No se emitió la factura: ' . $e->getMessage());
            }
        }

        return redirect()
            ->route('pedidos.show', $pedido)
            ->with('success', $mensaje);
    }
}
