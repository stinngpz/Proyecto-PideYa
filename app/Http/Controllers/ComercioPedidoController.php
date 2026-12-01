<?php

namespace App\Http\Controllers;

use App\Helpers\FlujoPedido;
use App\Http\Requests\EstadoPedidoComercioRequest;
use App\Models\Comercio;
use App\Models\EstadoPedido;
use App\Models\HistorialEstado;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\AsignacionPedido;

class ComercioPedidoController extends Controller
{
    private function comercioDe(Request $request): Comercio
    {
        return $request->user()->comercio
            ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');
    }

    public function index(Request $request)
    {
        $comercio = $this->comercioDe($request);
        $estados = EstadoPedido::orderBy('orden')->get();
        $filtro = $request->input('estado', 'activos');

        $base = Pedido::where('id_comercio', $comercio->id_comercio)
            ->when($request->input('periodo') === 'hoy', fn ($q) => $q->whereDate('fecha_creacion', today()))
            ->when($request->input('periodo') === '7', fn ($q) => $q->where('fecha_creacion', '>=', now()->subDays(7)))
            ->when($request->input('periodo') === '30', fn ($q) => $q->where('fecha_creacion', '>=', now()->subDays(30)))
            ->when($request->filled('buscar'), fn ($q) => $q->where('id_pedido', (int) ltrim($request->buscar, '#')));

        // conteo para las pestañas
        $conteos = (clone $base)
            ->selectRaw('id_estado, count(*) as cantidad')
            ->groupBy('id_estado')
            ->pluck('cantidad', 'id_estado');

        $idsActivos = $estados->whereIn('nombre', FlujoPedido::ACTIVOS)->pluck('id_estado');

        $pedidos = (clone $base)
            ->with(['estado', 'cliente', 'sucursal'])
            ->withCount('detalles')
            ->when($filtro === 'activos', fn ($q) => $q->whereIn('id_estado', $idsActivos))
            ->when(is_numeric($filtro), fn ($q) => $q->where('id_estado', (int) $filtro))
            ->orderByDesc('fecha_creacion')
            ->paginate(15)
            ->withQueryString();

        return view('comercio.pedidos.index', [
            'pedidos'       => $pedidos,
            'estados'       => $estados,
            'conteos'       => $conteos,
            'totalActivos'  => $conteos->only($idsActivos->all())->sum(),
            'filtro'        => $filtro,
        ]);
    }

    public function show(Request $request, int $id)
    {
        $pedido = Pedido::where('id_comercio', $this->comercioDe($request)->id_comercio)->with(['estado', 'cliente', 'sucursal','detalles.opciones', 'historialEstados.estadoNuevo', 'historialEstados.usuario', 'asignaciones.repartidor.usuario'])->findOrFail($id);

        return view('comercio.pedidos.show', [
            'pedido'     => $pedido,
            'siguientes' => FlujoPedido::siguientes($pedido->estado?->nombre),
            'asignacion' => $pedido->asignaciones->whereIn('estado', ['asignada', 'aceptada', 'completada'])->sortByDesc('id_asignacion')->first(),
        ]);
    }

    public function cambiarEstado(EstadoPedidoComercioRequest $request, int $id)
    {
        $pedido = Pedido::where('id_comercio', $this->comercioDe($request)->id_comercio)
            ->with('estado')
            ->findOrFail($id);

        $destino = $request->validated('estado');

        if (!in_array($destino, FlujoPedido::siguientes($pedido->estado?->nombre), true)) {
            return response()->json(['message' => 'Este pedido ya no se puede pasar a "' . $destino . '".'], 422);
        }

        $nuevo = EstadoPedido::where('nombre', $destino)->firstOrFail();

        DB::transaction(function () use ($pedido, $nuevo, $request) {
            HistorialEstado::create([
                'id_pedido'       => $pedido->id_pedido,
                'estado_anterior' => $pedido->id_estado,
                'nuevo_estado'    => $nuevo->id_estado,
                'id_usuario'      => $request->user()->id_usuario,
                'fecha_cambio'    => now(),
            ]);

            $pedido->update([
                'id_estado'          => $nuevo->id_estado,
                'motivo_cancelacion' => $nuevo->nombre === 'Cancelado' ? $request->validated('motivo') : $pedido->motivo_cancelacion,
            ]);
        });

        $mensaje = 'Pedido #' . $pedido->id_pedido . ': ' . $nuevo->nombre . '.';

        // Al aceptar se busca repartidor; si no hay, queda el botón "Solicitar repartidor"
        if ($nuevo->nombre === 'Aceptado' && !$pedido->asignaciones()->whereIn('estado', ['asignada', 'aceptada'])->exists()) {
            $asignacion = AsignacionPedido::asignar($pedido, $request->user()->id_usuario);
            $mensaje .= $asignacion
                ? ' Se le envió a ' . $asignacion->repartidor->usuario->nombre . '.'
                : ' No hay repartidores libres; solicítalo más tarde.';
        }

        return response()->json(['mensaje' => $mensaje]);
    }

        public function solicitarRepartidor(Request $request, int $id)
    {
        $pedido = Pedido::where('id_comercio', $this->comercioDe($request)->id_comercio)
            ->with('estado')
            ->findOrFail($id);

        if (!in_array($pedido->estado?->nombre, ['Aceptado', 'En preparación', 'Listo para recoger'], true)) {
            return response()->json(['message' => 'Primero acepta el pedido para pedir repartidor.'], 422);
        }

        if ($pedido->asignaciones()->whereIn('estado', ['asignada', 'aceptada'])->exists()) {
            return response()->json(['message' => 'Este pedido ya tiene repartidor.'], 422);
        }

        $asignacion = AsignacionPedido::asignar($pedido, $request->user()->id_usuario);

        if (!$asignacion) {
            return response()->json(['message' => 'No hay repartidores disponibles en tu ciudad. Intenta en unos minutos.'], 422);
        }

        return response()->json(['mensaje' => 'Se le envió el pedido a ' . $asignacion->repartidor->usuario->nombre . '.']);
    }
}
