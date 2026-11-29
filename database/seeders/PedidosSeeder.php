<?php

namespace Database\Seeders;

use App\Models\AsignacionPedido;
use App\Models\Comercio;
use App\Models\Comision;
use App\Models\ConfiguracionTarifa;
use App\Models\DetallePedido;
use App\Models\Direccion;
use App\Models\EstadoPedido;
use App\Models\Factura;
use App\Models\HistorialEstado;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Repartidor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// Pedidos de los últimos 30 días en todos los estados, con su detalle, historial,
// pago, asignación al repartidor y, si se entregaron, comisión y factura SAR.
class PedidosSeeder extends Seeder
{
    private const TOTAL = 35;

    // Recorrido normal de un pedido
    private const RECORRIDO = ['Pendiente', 'Aceptado', 'En preparación', 'Listo para recoger', 'En camino', 'Entregado'];

    public function run(): void
    {
        $estados = EstadoPedido::pluck('id_estado', 'nombre');

        $comercios = Comercio::where('estado_aprobacion', 'aprobado')
            ->whereHas('sucursales')
            ->with(['usuario', 'sucursales.zona', 'productos' => fn ($q) => $q->where('esta_disponible', true)->with('producto')])
            ->get()
            ->filter(fn ($c) => $c->productos->isNotEmpty())
            ->values();

        $direcciones = Direccion::with('zona')->get();
        $repartidores = Repartidor::where('estado_aprobacion', 'aprobado')->with('usuario')->get();

        if ($comercios->isEmpty() || $direcciones->isEmpty() || $repartidores->isEmpty()) {
            $this->command?->warn('PedidosSeeder: faltan comercios, direcciones o repartidores.');
            return;
        }

        for ($i = 0; $i < self::TOTAL; $i++) {
            // Los primeros 6 son de hoy y siguen activos; el resto son de días anteriores
            $final = match (true) {
                $i < 6  => self::RECORRIDO[$i % 5],
                $i % 7 === 0 => 'Cancelado',
                default => 'Entregado',
            };
            $creado = $i < 6
                ? now()->subMinutes(15 + $i * 12)
                : now()->subDays(rand(1, 29))->setTime(rand(8, 21), rand(0, 59));

            $this->crearPedido($comercios->random(), $direcciones->random(), $repartidores->random(), $final, $creado, $estados);
        }
    }

    private function crearPedido(Comercio $comercio, Direccion $direccion, Repartidor $repartidor, string $final, $creado, $estados): void
    {
        $sucursal = $comercio->sucursales->random();
        $km = round(rand(10, 80) / 10, 1);
        $tarifa = ConfiguracionTarifa::paraCiudad($sucursal->zona?->id_ciudad);

        // 1 a 3 productos distintos del menú del comercio
        $lineas = $comercio->productos->random(min(rand(1, 3), $comercio->productos->count()))
            ->map(fn ($item) => ['item' => $item, 'cantidad' => rand(1, 3)]);

        $subtotal = $lineas->sum(fn ($l) => $l['item']->precio * $l['cantidad']);
        $envio = $tarifa ? $tarifa->costoEnvio($km) : (float) $comercio->costo_delivery_base;
        $propina = $final === 'Entregado' && rand(0, 1) ? 20 : 0;
        $base = round($subtotal + $envio, 2);
        $isv = round($base * 0.15, 2);

        $pedido = Pedido::create([
            'id_cliente'            => $direccion->id_usuario,
            'id_comercio'           => $comercio->id_comercio,
            'id_sucursal'           => $sucursal->id_sucursal,
            'id_direccion'          => $direccion->id_direccion,
            'id_estado'             => $estados[$final],
            'latitud_entrega'       => $direccion->latitud_envio,
            'longitud_entrega'      => $direccion->longitud_envio,
            'direccion_entrega'     => $direccion->detalle_calle,
            'instrucciones_entrega' => $direccion->referencia,
            'distancia_km'          => $km,
            'subtotal'              => $subtotal,
            'tarifa_envio'          => $envio,
            'pago_repartidor'       => $tarifa ? $tarifa->pagoRepartidor($km) : 0,
            'descuento'             => 0,
            'base_gravada'          => $base,
            'isv'                   => $isv,
            'propina'               => $propina,
            'total'                 => $base + $isv + $propina,
            'eta_minutos'           => $comercio->tiempo_promedio_min + (int) round($km * 3),
            'motivo_cancelacion'    => $final === 'Cancelado' ? 'Producto agotado' : null,
            'fecha_creacion'        => $creado,
            'fecha_entrega'         => $final === 'Entregado' ? $creado->copy()->addMinutes(45) : null,
        ]);

        foreach ($lineas as $linea) {
            DetallePedido::create([
                'id_pedido'            => $pedido->id_pedido,
                'id_comercio'          => $comercio->id_comercio,
                'id_comercio_producto' => $linea['item']->id_comercio_producto,
                'nombre_producto'      => $linea['item']->producto->nombre,
                'cantidad'             => $linea['cantidad'],
                'precio_normal'        => $linea['item']->precio,
                'subtotal_linea'       => $linea['item']->precio * $linea['cantidad'],
            ]);
        }

        // Historial: un cancelado se rechaza al inicio; los demás avanzan hasta su estado final
        $pasos = $final === 'Cancelado'
            ? ['Cancelado']
            : array_slice(self::RECORRIDO, 1, array_search($final, self::RECORRIDO, true));
        $anterior = $estados['Pendiente'];
        $momento = $creado->copy();

        foreach ($pasos as $paso) {
            $momento = $momento->copy()->addMinutes(rand(3, 12));
            HistorialEstado::create([
                'id_pedido'       => $pedido->id_pedido,
                'estado_anterior' => $anterior,
                'nuevo_estado'    => $estados[$paso],
                'id_usuario'      => in_array($paso, ['En camino', 'Entregado'], true) ? $repartidor->id_usuario : $comercio->id_usuario,
                'fecha_cambio'    => $momento,
            ]);
            $anterior = $estados[$paso];
        }

        // Se pagó con tarjeta al hacer el pedido; si se canceló, se reembolsó
        Pago::create([
            'id_pedido'      => $pedido->id_pedido,
            'metodo'         => 'tarjeta',
            'monto'          => $pedido->total,
            'transaccion_id' => 'TX-' . Str::upper(Str::random(10)),
            'estado'         => $final === 'Cancelado' ? 'reembolsado' : 'pagado',
            'fecha_pago'     => $creado,
        ]);

        // Repartidor asignado cuando el pedido ya está listo o en camino
        if (in_array($final, ['Listo para recoger', 'En camino', 'Entregado'], true)) {
            AsignacionPedido::create([
                'id_pedido'        => $pedido->id_pedido,
                'id_repartidor'    => $repartidor->id_repartidor,
                'estado'           => match ($final) {
                    'Entregado' => 'completada',
                    'En camino' => 'aceptada',
                    default     => 'asignada',
                },
                'fecha_asignacion' => $creado->copy()->addMinutes(20),
                'fecha_respuesta'  => $final === 'Listo para recoger' ? null : $creado->copy()->addMinutes(22),
            ]);
        }

        // Entregado: igual que en la app, se registra la comisión y se emite la factura
        if ($final === 'Entregado') {
            Comision::registrar($pedido);
            $factura = Factura::emitir($pedido);
            $factura->update(['fecha_emision' => $pedido->fecha_entrega]);
        }
    }
}
