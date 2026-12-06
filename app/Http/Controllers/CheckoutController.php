<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmarPedidoRequest;
use App\Http\Requests\CotizacionRequest;
use App\Models\Carrito;
use App\Models\ComercioProducto;
use App\Models\Cupon;
use App\Models\DetallePedido;
use App\Models\Direccion;
use App\Models\EstadoPedido;
use App\Models\HistorialEstado;
use App\Models\OfertaAplicada;
use App\Models\Pago;
use App\Models\Pedido;
use App\Support\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CheckoutController extends Controller
{
    public function carrito()
    {
        return view('cliente.carrito');
    }

    public function checkout()
    {
        return view('cliente.checkout');
    }

    public function cotizar(CotizacionRequest $request)
    {
        $datos = $request->validated();

        $carrito = $this->carritoVigente($request);
        if (!$carrito) {
            return response()->json(['message' => 'Tu carrito está vacío.'], 404);
        }

        $direccion = $this->direccionDe($request, (int) $datos['id_direccion']);
        if (!$direccion) {
            return response()->json(['message' => 'Elige una de tus direcciones guardadas.'], 404);
        }

        try {
            $cotizacion = Cotizacion::calcular($carrito, $direccion, (float) ($datos['propina'] ?? 0), $request->user(), $datos['cupon'] ?? null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        unset($cotizacion['lineas']);

        return response()->json($cotizacion);
    }

    public function confirmar(ConfirmarPedidoRequest $request)
    {
        $datos = $request->validated();

        $usuario = $request->user();
        $carrito = $this->carritoVigente($request);

        if (!$carrito || !$carrito->items()->exists()) {
            return response()->json(['message' => 'Tu carrito está vacío o venció. Agrega productos para continuar.'], 422);
        }

        $direccion = $this->direccionDe($request, (int) $datos['id_direccion']);
        if (!$direccion) {
            return response()->json(['message' => 'Elige una de tus direcciones guardadas.'], 422);
        }

        $carrito->load('comercio');
        if ($carrito->comercio->estado_aprobacion !== 'aprobado' || !$carrito->comercio->esta_activado) {
            return response()->json(['message' => $carrito->comercio->nombre . ' no está recibiendo pedidos en este momento.'], 422);
        }

        try {
            $cotizacion = Cotizacion::calcular($carrito, $direccion, (float) ($datos['propina'] ?? 0), $request->user(), $datos['cupon'] ?? null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        if ($cotizacion['cupon']['error'] ?? null) {
            return response()->json(['message' => $cotizacion['cupon']['error'] . ' Quítalo para continuar.'], 422);
        }

        foreach ($cotizacion['lineas'] as $linea) {
            if (!$linea['disponible']) {
                return response()->json(['message' => $linea['nombre'] . ' ya no está disponible. Quítalo del carrito para continuar.'], 422);
            }
        }

        $instrucciones = Str::limit(
            trim(($datos['instrucciones'] ?? '') !== '' ? $datos['instrucciones'] . ' | Ref: ' . $direccion->referencia : $direccion->referencia),
            255,
            ''
        );

        try {
            $pedido = DB::transaction(function () use ($carrito, $usuario, $direccion, $cotizacion, $instrucciones) {
                if (!Carrito::lockForUpdate()->find($carrito->id_carrito)) {
                    throw new \DomainException('Este pedido ya fue confirmado.');
                }

                // Las tiendas manejan inventario: se descuenta aquí. lockForUpdate evita que dos
                // clientes se lleven la última unidad al mismo tiempo.
                foreach (collect($cotizacion['lineas'])->groupBy('id_comercio_producto') as $idProducto => $lineas) {
                    $producto = ComercioProducto::lockForUpdate()->find($idProducto);
                    $cantidad = $lineas->sum('cantidad');

                    if ($producto->stock === null) {
                        continue;
                    }
                    if ($producto->stock < $cantidad) {
                        throw new \DomainException('Solo quedan ' . $producto->stock . ' unidades de ' . $lineas->first()['nombre'] . '. Ajusta tu carrito.');
                    }
                    $producto->decrement('stock', $cantidad);
                    if ($producto->stock <= 0) {
                        $producto->update(['esta_disponible' => false]);
                    }
                }

                $pendiente = EstadoPedido::where('nombre', 'Recibido')->firstOrFail();

                $pedido = Pedido::create([
                    'id_cliente'            => $usuario->id_usuario,
                    'id_comercio'           => $carrito->id_comercio,
                    'id_sucursal'           => $cotizacion['sucursal']['id'],
                    'id_direccion'          => $direccion->id_direccion,
                    'id_estado'             => $pendiente->id_estado,
                    'latitud_entrega'       => $direccion->latitud_envio,
                    'longitud_entrega'      => $direccion->longitud_envio,
                    'direccion_entrega'     => Str::limit($direccion->detalle_calle, 255, ''),
                    'instrucciones_entrega' => $instrucciones,
                    'distancia_km'          => $cotizacion['distancia_km'],
                    'subtotal'              => $cotizacion['subtotal'],
                    'tarifa_envio'          => $cotizacion['tarifa_envio'],
                    'pago_repartidor'       => $cotizacion['pago_repartidor'],
                    'descuento'             => $cotizacion['descuento'],
                    'descuento_tercera_edad' => $cotizacion['descuento_tercera_edad'],
                    'base_gravada'          => $cotizacion['base_gravada'],
                    'isv'                   => $cotizacion['isv'],
                    'propina'               => $cotizacion['propina'],
                    'total'                 => $cotizacion['total'],
                    'eta_minutos'           => $cotizacion['eta_minutos'],
                    'fecha_creacion'        => now(),
                ]);

                if ($cotizacion['oferta']) {
                    OfertaAplicada::create([
                        'id_oferta'       => $cotizacion['oferta']['id'],
                        'id_pedido'       => $pedido->id_pedido,
                        'monto_descuento' => $cotizacion['descuento_oferta'],
                    ]);
                }

                foreach ($cotizacion['lineas'] as $linea) {
                    $detalle = DetallePedido::create([
                        'id_pedido'            => $pedido->id_pedido,
                        'id_comercio'          => $carrito->id_comercio,
                        'id_comercio_producto' => $linea['id_comercio_producto'],
                        'nombre_producto'      => $linea['nombre'],
                        'cantidad'             => $linea['cantidad'],
                        'precio_normal'        => $linea['precio_base'],
                        'subtotal_linea'       => $linea['subtotal'],
                        'notas_comercio'       => $linea['notas'],
                    ]);

                    foreach ($linea['opciones'] as $opcion) {
                        DB::table('detalle_pedido_opciones')->insert([
                            'id_detalle'       => $detalle->id_detalle,
                            'id_opcion'        => $opcion['id'],
                            'nombre_opcion'    => $opcion['nombre'],
                            'precio_adicional' => $opcion['precio'],
                            'created_at'       => now(),
                            'updated_at'       => now(),
                        ]);
                    }
                }

                HistorialEstado::create([
                    'id_pedido'       => $pedido->id_pedido,
                    'estado_anterior' => null,
                    'nuevo_estado'    => $pendiente->id_estado,
                    'id_usuario'      => $usuario->id_usuario,
                    'fecha_cambio'    => now(),
                ]);

                // El cupón suma un uso; lockForUpdate evita que dos clientes gasten el último a la vez
                $idCupon = $cotizacion['cupon']['id'] ?? null;
                if ($idCupon) {
                    $cupon = Cupon::lockForUpdate()->find($idCupon);
                    if (!$cupon || !$cupon->vigente()) {
                        throw new \DomainException('El cupón ' . $cotizacion['cupon']['codigo'] . ' se agotó. Quítalo para continuar.');
                    }
                    $cupon->increment('usos_actuales');
                }

                Pago::create([
                    'id_pedido'      => $pedido->id_pedido,
                    'id_cupon'       => $idCupon,
                    'metodo'         => 'simulado',
                    'monto'          => $cotizacion['total'],
                    'transaccion_id' => 'SIM-' . strtoupper(Str::random(10)),
                    'estado'         => 'pagado',
                    'fecha_pago'     => now(),
                ]);

                $carrito->delete();

                return $pedido;
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 409);
        }

        $pago = $pedido->pagos()->first();

        return response()->json([
            'pedido' => [
                'id'           => $pedido->id_pedido,
                'comercio'     => $carrito->comercio->nombre,
                'estado'       => 'Recibido',
                'total'        => (float) $pedido->total,
                'eta_minutos'  => $pedido->eta_minutos,
                'direccion'    => $direccion->nombre . ': ' . $direccion->detalle_calle,
                'instrucciones' => $pedido->instrucciones_entrega,
                'transaccion'  => $pago?->transaccion_id,
            ],
        ], 201);
    }

    private function carritoVigente(Request $request): ?Carrito
    {
        $carrito = Carrito::where('id_cliente', $request->user()->id_usuario)->first();

        if ($carrito && $carrito->expira_en->isPast()) {
            $carrito->delete();
            return null;
        }

        return $carrito;
    }

    private function direccionDe(Request $request, int $id): ?Direccion
    {
        return $request->user()->direcciones()->where('id_direccion', $id)->first();
    }
}
