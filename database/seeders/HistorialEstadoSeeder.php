<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class HistorialEstadoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $estados = DB::table('estados_pedido')->pluck('id_estado', 'nombre');

        // Último cambio de cada estado: [estado anterior, minutos desde la creación, quién lo hace]
        $reglas = [
            'Pendiente'         => [null,                'cliente',    0],
            'Confirmado'        => ['Pendiente',         'comercio',   3],
            'En preparación'    => ['Confirmado',        'comercio',   8],
            'Listo para retiro' => ['En preparación',    'comercio',  20],
            'En camino'         => ['Listo para retiro', 'repartidor', 25],
            'Entregado'         => ['En camino',         'repartidor', 0], // usa la fecha de entrega del pedido
            'Cancelado'         => ['Pendiente',         'cliente',   10],
        ];

        $pedidos = DB::table('pedidos')
            ->join('estados_pedido', 'estados_pedido.id_estado', '=', 'pedidos.id_estado')
            ->join('comercios', 'comercios.id_comercio', '=', 'pedidos.id_comercio')
            ->orderBy('pedidos.id_pedido')
            ->get([
                'pedidos.id_pedido', 'pedidos.id_cliente', 'pedidos.fecha_creacion',
                'pedidos.fecha_entrega', 'estados_pedido.nombre as estado',
                'comercios.id_usuario as usuario_comercio',
            ]);

        $filas = [];

        foreach ($pedidos as $p) {
            [$anterior, $rol, $minutos] = $reglas[$p->estado];

            // Quién hace el cambio
            if ($rol === 'cliente') {
                $idUsuario = $p->id_cliente;
            } elseif ($rol === 'comercio') {
                $idUsuario = $p->usuario_comercio;
            } else {
                // Usuario del repartidor asignado (NULL si el pedido aún no tiene asignación)
                $idUsuario = DB::table('asignaciones_pedido')
                    ->join('repartidores', 'repartidores.id_repartidor', '=', 'asignaciones_pedido.id_repartidor')
                    ->where('asignaciones_pedido.id_pedido', $p->id_pedido)
                    ->where('asignaciones_pedido.es_vigente', 1)
                    ->value('repartidores.id_usuario');
            }

            // Cuándo ocurrió el cambio
            $fecha = $p->estado === 'Entregado'
                ? $p->fecha_entrega
                : Carbon::parse($p->fecha_creacion)->addMinutes($minutos);

            $filas[] = [
                'id_pedido'       => $p->id_pedido,
                'estado_anterior' => $anterior ? $estados[$anterior] : null,
                'nuevo_estado'    => $estados[$p->estado],
                'id_usuario'      => $idUsuario,
                'fecha_cambio'    => $fecha,
                'created_at'      => $now,
                'updated_at'      => $now,
            ];
        }

        DB::table('historial_estado')->insert($filas);
    }
}