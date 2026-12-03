<?php

namespace App\Http\Controllers;

use App\Helpers\FlujoPedido;
use App\Models\AsignacionPedido;
use App\Models\Comision;
use App\Models\EstadoPedido;
use App\Models\Factura;
use App\Models\Pedido;
use App\Models\PostulacionPedido;
use App\Models\Repartidor;
use App\Models\SeguimientoRepartidor;
use App\Support\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class RepartidorPanelController extends Controller
{
    private function repartidorDe(Request $request): Repartidor
    {
        // el middleware "aprobado" que ya reviso que exitia
        return $request->user()->repartidor;
    }

    // Asignación del repartidor en el estado indicado; si no es suya, 404
    private function asignacionDe(Repartidor $repartidor, int $id, string $estado): AsignacionPedido
    {
        return $repartidor->asignaciones()
            ->where('estado', $estado)
            ->with(['pedido.estado', 'pedido.sucursal'])
            ->findOrFail($id);
    }

    // Pedidos que buscan repartidor y le aparecen a este (los de su zona, o de su ciudad si en la zona no hay nadie)
    private function disponiblesPara(Repartidor $repartidor)
    {
        if ($repartidor->estado !== 'disponible') {
            return collect();
        }

        $repartidor->loadMissing('zona');

        return Pedido::whereIn('id_estado', EstadoPedido::whereIn('nombre', Pedido::BUSCAN_REPARTIDOR)->pluck('id_estado'))
            ->whereDoesntHave('asignaciones', fn ($q) => $q->whereIn('estado', ['asignada', 'aceptada', 'completada']))
            ->whereDoesntHave('postulaciones', fn ($q) => $q->where('id_repartidor', $repartidor->id_repartidor)->where('estado', 'descartado'))
            ->whereHas('sucursal.zona', fn ($q) => $q->where('id_ciudad', $repartidor->zona?->id_ciudad))
            ->with(['comercio', 'sucursal.zona'])
            ->orderBy('fecha_creacion')
            ->get()
            ->filter(fn (Pedido $p) => $p->repartidoresElegibles()->contains('id_repartidor', $repartidor->id_repartidor))
            ->values();
    }

    private function distanciaA(Repartidor $repartidor, Pedido $pedido): float
    {
        if ($repartidor->latitud_actual === null) {
            return 999;
        }

        return round(Cotizacion::distanciaKm(
            (float) $repartidor->latitud_actual, (float) $repartidor->longitud_actual,
            (float) $pedido->sucursal->latitud, (float) $pedido->sucursal->longitud
        ), 2);
    }

    // "Aceptar" un pedido de la zona: queda postulado y al cerrar la ventana gana el más cercano
    public function postular(Request $request, int $id)
    {
        $repartidor = $this->repartidorDe($request);
        $pedido = $this->disponiblesPara($repartidor)->firstWhere('id_pedido', $id);

        if (!$pedido) {
            return response()->json(['message' => 'Este pedido ya no está disponible.'], 422);
        }

        PostulacionPedido::firstOrCreate(
            ['id_pedido' => $id, 'id_repartidor' => $repartidor->id_repartidor],
            ['distancia_km' => $this->distanciaA($repartidor, $pedido), 'postulado_en' => now()]
        );

        return $this->resultado($request, $id);
    }

    public function resultado(Request $request, int $id)
    {
        PostulacionPedido::resolver($id);

        $postulacion = PostulacionPedido::where('id_pedido', $id)
            ->where('id_repartidor', $this->repartidorDe($request)->id_repartidor)
            ->firstOrFail();

        if ($postulacion->estado === 'postulado') {
            $primero = PostulacionPedido::where('id_pedido', $id)->min('postulado_en');
            $faltan = max(0, PostulacionPedido::VENTANA_SEGUNDOS - now()->diffInSeconds($primero, true));

            return response()->json(['estado' => 'esperando', 'segundos' => (int) ceil($faltan)]);
        }

        return response()->json(['estado' => $postulacion->estado === 'ganador' ? 'ganaste' : 'perdiste']);
    }

    public function tablero(Request $request)
    {
        $repartidor = $this->repartidorDe($request);

        $pendientes = $repartidor->asignaciones()
            ->where('estado', 'asignada')
            ->with(['pedido.comercio', 'pedido.sucursal'])
            ->orderBy('fecha_asignacion')
            ->get();

        $actual = $repartidor->asignaciones()
            ->where('estado', 'aceptada')
            ->with(['pedido.estado', 'pedido.comercio', 'pedido.sucursal', 'pedido.cliente', 'pedido.detalles'])
            ->first();

        $hoy = $repartidor->asignaciones()
            ->where('estado', 'completada')
            ->whereHas('pedido', fn ($q) => $q->whereDate('fecha_entrega', today()))
            ->with('pedido')
            ->get();

        $meta = $repartidor->metas()
            ->where('fecha_inicio', '<=', now())
            ->where('fecha_fin', '>=', now())
            ->first();

        return view('repartidor.tablero', [
            'repartidor'  => $repartidor->load('zona'),
            'pendientes'  => $pendientes,
            'actual'      => $actual,
            'entregasHoy' => $hoy->count(),
            'gananciaHoy' => $hoy->sum(fn ($a) => $a->pedido->pago_repartidor + $a->pedido->propina),
            'meta'        => $meta,
            'seguimiento' => $actual?->pedido->seguimiento(),
            'firma'       => $this->firma($repartidor),
            'disponibles' => $this->disponiblesPara($repartidor)->each(fn ($p) => $p->distancia_repartidor = $this->distanciaA($repartidor, $p)),
        ]);
    }

    // Resume sus pedidos abiertos; si cambia, el tablero se recarga
    private function firma(Repartidor $repartidor): string
    {
        return $this->disponiblesPara($repartidor)->pluck('id_pedido')->join(',') . '#' . $repartidor->asignaciones()
            ->whereIn('estado', ['asignada', 'aceptada'])
            ->with('pedido:id_pedido,id_estado')
            ->get()
            ->map(fn ($a) => $a->id_asignacion . $a->estado . $a->pedido->id_estado)
            ->join('|');
    }

    public function novedades(Request $request)
    {
        $repartidor = $this->repartidorDe($request);

        return response()->json([
            'firma'       => $this->firma($repartidor),
            'disponibles' => $this->disponiblesPara($repartidor)->pluck('id_pedido'),
        ]);
    }

    public function conexion(Request $request)
    {
        $repartidor = $this->repartidorDe($request);

        if ($repartidor->estado === 'ocupado') {
            return response()->json(['message' => 'Termina tu entrega antes de desconectarte.'], 422);
        }

        $nuevo = $repartidor->estado === 'disponible' ? 'desconectado' : 'disponible';
        $repartidor->update(['estado' => $nuevo]);

        return response()->json(['mensaje' => $nuevo === 'disponible' ? 'Estás conectado.' : 'Te desconectaste.']);
    }

    public function ubicacion(Request $request)
    {
        $datos = $request->validate([
            'latitud'  => ['required', 'numeric', 'between:12.9,16.6'],
            'longitud' => ['required', 'numeric', 'between:-89.5,-83.0'],
        ]);

        $repartidor = $this->repartidorDe($request);
        $repartidor->update([
            'latitud_actual'       => $datos['latitud'],
            'longitud_actual'      => $datos['longitud'],
            'ultima_actualizacion' => now(),
        ]);

        $asignacion = $repartidor->asignaciones()->where('estado', 'aceptada')->first();

        if ($asignacion) {
            SeguimientoRepartidor::create([
                'id_asignacion' => $asignacion->id_asignacion,
                'evento'        => 'ubicacion',
                'latitud'       => $datos['latitud'],
                'longitud'      => $datos['longitud'],
                'registrado_en' => now(),
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function simular(Request $request)
    {
        $datos = $request->validate([
            'puntos'       => ['required', 'array', 'min:2', 'max:300'],
            'puntos.*.lat' => ['required', 'numeric', 'between:12.9,16.6'],
            'puntos.*.lng' => ['required', 'numeric', 'between:-89.5,-83.0'],
            'segundos'     => ['required', 'integer', 'min:10', 'max:600'],
            'km'           => ['required', 'numeric', 'min:0'],
            'min'          => ['required', 'numeric', 'min:0'],
        ]);

        $asignacion = $this->repartidorDe($request)->asignaciones()->where('estado', 'aceptada')->firstOrFail();
        $puntos = array_map(fn ($p) => ['lat' => (float) $p['lat'], 'lng' => (float) $p['lng']], $datos['puntos']);
        $asignacion->iniciarSimulacion($puntos, $datos['segundos'], $datos['km'], $datos['min']);

        return response()->json(['ok' => true]);
    }

    public function aceptar(Request $request, int $id)
    {
        $asignacion = $this->asignacionDe($this->repartidorDe($request), $id, 'asignada');

        DB::transaction(function () use ($asignacion, $request) {
            $asignacion->update(['estado' => 'aceptada', 'fecha_respuesta' => now()]);
            if ($asignacion->pedido->estado?->nombre === 'En Cocina') {
                FlujoPedido::cambiar($asignacion->pedido, 'Asignado a Repartidor', $request->user()->id_usuario);
            }
        });

        return response()->json(['mensaje' => 'Aceptaste el pedido #' . $asignacion->id_pedido . '.']);
    }

    public function rechazar(Request $request, int $id)
    {
        $request->validate(['motivo' => ['required', 'string', 'max:255']], ['motivo.required' => 'Escribe por qué lo rechazas.']);

        $repartidor = $this->repartidorDe($request);
        $asignacion = $this->asignacionDe($repartidor, $id, 'asignada');

        DB::transaction(function () use ($asignacion, $repartidor, $request) {
            $asignacion->update([
                'estado'          => 'rechazada',
                'fecha_respuesta' => now(),
                'motivo_rechazo'  => $request->input('motivo'),
            ]);
            $repartidor->update(['estado' => 'disponible']);
        });

        // al no tener repartidor, el pedido vuelve a aparecerles a los repartidores de la zona
        return response()->json(['mensaje' => 'Rechazado. El pedido vuelve a la lista de la zona.']);
    }

    public function recoger(Request $request, int $id)
    {
        $asignacion = $this->asignacionDe($this->repartidorDe($request), $id, 'aceptada');
        $pedido = $asignacion->pedido;

        if ($pedido->estado?->nombre !== 'Asignado a Repartidor') {
            return response()->json(['message' => 'Este pedido ya no está por recoger.'], 422);
        }

        DB::transaction(function () use ($request, $asignacion, $pedido) {
            FlujoPedido::cambiar($pedido, 'En Ruta', $request->user()->id_usuario);
            $asignacion->terminarSimulacion();

            SeguimientoRepartidor::create([
                'id_asignacion' => $asignacion->id_asignacion,
                'evento'        => 'retiro_comercio',
                'latitud'       => $pedido->sucursal->latitud,
                'longitud'      => $pedido->sucursal->longitud,
                'registrado_en' => now(),
            ]);
        });

        return response()->json(['mensaje' => 'Pedido recogido. Ahora llévalo al cliente.']);
    }

    public function entregar(Request $request, int $id)
    {
        $repartidor = $this->repartidorDe($request);
        $asignacion = $this->asignacionDe($repartidor, $id, 'aceptada');
        $pedido = $asignacion->pedido;

        if ($pedido->estado?->nombre !== 'En Ruta') {
            return response()->json(['message' => 'Primero marca que recogiste el pedido.'], 422);
        }

        DB::transaction(function () use ($request, $repartidor, $asignacion, $pedido) {
            FlujoPedido::cambiar($pedido, 'Entregado', $request->user()->id_usuario);
            $asignacion->terminarSimulacion();
            $pedido->update(['fecha_entrega' => now()]);
            $asignacion->update(['estado' => 'completada']);
            $repartidor->update(['estado' => 'disponible']);

            SeguimientoRepartidor::create([
                'id_asignacion' => $asignacion->id_asignacion,
                'evento'        => 'entrega_cliente',
                'latitud'       => $pedido->latitud_entrega,
                'longitud'      => $pedido->longitud_entrega,
                'registrado_en' => now(),
            ]);

            Comision::registrar($pedido);

            // suma la entrega a la meta vigente
            $repartidor->metas()
                ->where('fecha_inicio', '<=', now())
                ->where('fecha_fin', '>=', now())
                ->increment('entregas_realizadas');
        });

        // si el comercio no tiene CAI vigente, la factura se emite luego desde Facturación SAR
        try {
            Factura::emitir($pedido);
        } catch (RuntimeException) {
        }

        return response()->json(['mensaje' => 'Pedido #' . $pedido->id_pedido . ' entregado.']);
    }
}