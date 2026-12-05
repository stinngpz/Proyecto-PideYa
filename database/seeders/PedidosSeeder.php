<?php

namespace Database\Seeders;

use App\Models\AsignacionPedido;
use App\Models\Comercio;
use App\Models\ConfiguracionTarifa;
use App\Models\DetallePedido;
use App\Models\Direccion;
use App\Models\EstadoPedido;
use App\Models\HistorialEstado;
use App\Models\Pago;
use App\Models\Pedido;
use App\Models\Repartidor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Pedidos de los ultimos 30 dias. Opciones, descuentos y facturas van en otros seeders.
// Sucursal, direccion y repartidor de cada pedido son de la misma ciudad.
class PedidosSeeder extends Seeder
{
    private const TOTAL = 30;

    // Recorrido normal de un pedido
    private const RECORRIDO = ['Recibido', 'En Cocina', 'Asignado a Repartidor', 'En Ruta', 'Entregado'];

    // Minutos desde la creacion en que ocurre cada paso (SeguimientoRepartidorSeeder usa los mismos)
    private const MINUTOS = ['En Cocina' => 5, 'Asignado a Repartidor' => 20, 'En Ruta' => 25, 'Entregado' => 45];

    private array $conGrupos = [];
    private $ciudadDeZona;

    public function run(): void
    {
        $estados = EstadoPedido::pluck('id_estado', 'nombre');
        $this->ciudadDeZona = DB::table('zonas')->pluck('id_ciudad', 'id_zona');
        $this->conGrupos = DB::table('grupos_opciones')->pluck('id_comercio_producto')->all();

        $comercios = Comercio::where('estado_aprobacion', 'aprobado')
            ->whereHas('sucursales')
            ->with(['usuario', 'sucursales.zona', 'productos' => fn ($q) => $q->where('esta_disponible', true)->with('producto')])
            ->get()
            ->filter(fn ($c) => $c->productos->isNotEmpty())
            ->values();

        $direcciones = Direccion::with('zona')->get();
        $repartidores = Repartidor::where('estado_aprobacion', 'aprobado')->with('usuario')->get();

        // Sucursales que tienen al menos una direccion de cliente en su misma ciudad
        $candidatas = collect();
        foreach ($comercios as $comercio) {
            foreach ($comercio->sucursales as $sucursal) {
                $ciudad = $this->ciudadDeZona[$sucursal->id_zona] ?? null;
                $cercanas = $direcciones->filter(fn ($d) => ($this->ciudadDeZona[$d->id_zona] ?? null) === $ciudad);

                if ($ciudad !== null && $cercanas->isNotEmpty()) {
                    $candidatas->push([$comercio, $sucursal, $cercanas]);
                }
            }
        }

        if ($candidatas->isEmpty() || $repartidores->isEmpty()) {
            $this->command?->warn('PedidosSeeder: faltan comercios, direcciones o repartidores en la misma ciudad.');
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

            [$comercio, $sucursal, $cercanas] = $candidatas->random();
            $direccion = $cercanas->random();

            // Un repartidor de esa ciudad; si el pedido sigue en curso, uno que no este ocupado
            $ciudad = $this->ciudadDeZona[$sucursal->id_zona];
            $delaCiudad = $repartidores->filter(fn ($r) => ($this->ciudadDeZona[$r->id_zona] ?? null) === $ciudad);
            if (in_array($final, ['Asignado a Repartidor', 'En Ruta'], true)) {
                $delaCiudad = $delaCiudad->filter(fn ($r) => $r->estado !== 'ocupado');
            }
            $repartidor = ($delaCiudad->isNotEmpty() ? $delaCiudad : $repartidores)->random();

            $this->crearPedido($comercio, $sucursal, $direccion, $repartidor, $final, $creado, $estados);
        }
    }

    private function crearPedido(Comercio $comercio, $sucursal, Direccion $direccion, Repartidor $repartidor, string $final, $creado, $estados): void
    {
        // distancia real entre la sucursal y la direccion de entrega
        $km = max(0.5, round($this->distanciaKm(
            (float) $sucursal->latitud, (float) $sucursal->longitud,
            (float) $direccion->latitud_envio, (float) $direccion->longitud_envio
        ), 1));
        $tarifa = ConfiguracionTarifa::paraCiudad($sucursal->zona?->id_ciudad);

        // 1 a 3 productos distintos del menú; el primero con opciones si el comercio tiene alguno
        $productos = $comercio->productos;
        $conOpciones = $productos->filter(fn ($p) => in_array($p->id_comercio_producto, $this->conGrupos))->shuffle();
        $sinOpciones = $productos->reject(fn ($p) => in_array($p->id_comercio_producto, $this->conGrupos))->shuffle();

        $lineas = $conOpciones->take(1)
            ->concat($sinOpciones)
            ->concat($conOpciones->slice(1))
            ->take(min(rand(1, 3), $productos->count()))
            ->map(fn ($item) => ['item' => $item, 'cantidad' => rand(1, 3)]);

        $subtotal = $lineas->sum(fn ($l) => $l['item']->precio * $l['cantidad']);
        $envio = $tarifa ? $tarifa->costoEnvio($km) : (float) $comercio->costo_delivery_base;
        $propina = $final === 'Entregado' && rand(0, 1) ? 20 : 0;
        // el precio ya incluye ISV
        $base = round($subtotal / 1.15, 2);
        $isv = round($subtotal - $base, 2);

        // momento de cada paso: el historial, la asignacion y la entrega usan las mismas horas
        $momentos = [];
        if ($final === 'Cancelado') {
            $momentos['Cancelado'] = $creado->copy()->addMinutes(rand(3, 12));
        } else {
            foreach (array_slice(self::RECORRIDO, 1, array_search($final, self::RECORRIDO, true)) as $paso) {
                $momentos[$paso] = $creado->copy()->addMinutes(self::MINUTOS[$paso]);
            }
        }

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
            'total'                 => $subtotal + $envio + $propina,
            'eta_minutos'           => $comercio->tiempo_promedio_min + (int) round($km * 3),
            'motivo_cancelacion'    => $final === 'Cancelado' ? 'Producto agotado' : null,
            'fecha_creacion'        => $creado,
            'fecha_entrega'         => $final === 'Entregado' ? $momentos['Entregado'] : null,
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

        $anterior = $estados['Recibido'];

        foreach ($momentos as $paso => $momento) {
            HistorialEstado::create([
                'id_pedido'       => $pedido->id_pedido,
                'estado_anterior' => $anterior,
                'nuevo_estado'    => $estados[$paso],
                'id_usuario'      => in_array($paso, ['Asignado a Repartidor', 'En Ruta', 'Entregado'], true) ? $repartidor->id_usuario : $comercio->id_usuario,
                'fecha_cambio'    => $momento,
            ]);
            $anterior = $estados[$paso];
        }

        Pago::create([
            'id_pedido'      => $pedido->id_pedido,
            'metodo'         => 'tarjeta',
            'monto'          => $pedido->total,
            'transaccion_id' => 'TX-' . Str::upper(Str::random(10)),
            'estado'         => $final === 'Cancelado' ? 'reembolsado' : 'pagado',
            'fecha_pago'     => $creado,
        ]);

        if (in_array($final, ['Asignado a Repartidor', 'En Ruta', 'Entregado'], true)) {
            AsignacionPedido::create([
                'id_pedido'        => $pedido->id_pedido,
                'id_repartidor'    => $repartidor->id_repartidor,
                'estado'           => $final === 'Entregado' ? 'completada' : 'aceptada',
                'fecha_asignacion' => $momentos['Asignado a Repartidor'],
                'fecha_respuesta'  => $momentos['Asignado a Repartidor']->copy()->addMinutes(2),
            ]);

            if ($final !== 'Entregado') {
                $repartidor->update(['estado' => 'ocupado']);
            }
        }
    }

    // Distancia en km entre dos coordenadas (haversine)
    private function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 6371 * 2 * atan2(sqrt($a), sqrt(1 - $a));
    }
}
