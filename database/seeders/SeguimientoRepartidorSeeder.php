<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class SeguimientoRepartidorSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Asignaciones en las que el repartidor ya salio
        $asignaciones = DB::table('asignaciones_pedido')
            ->join('pedidos', 'pedidos.id_pedido', '=', 'asignaciones_pedido.id_pedido')
            ->join('sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->whereIn('asignaciones_pedido.estado', ['aceptada', 'completada'])
            ->orderBy('asignaciones_pedido.id_asignacion')
            ->get([
                'asignaciones_pedido.id_asignacion', 'asignaciones_pedido.estado',
                'pedidos.fecha_creacion', 'pedidos.fecha_entrega',
                'pedidos.latitud_entrega', 'pedidos.longitud_entrega',
                'sucursales.latitud as lat_sucursal', 'sucursales.longitud as lng_sucursal',
            ]);

        $filas = [];

        foreach ($asignaciones as $a) {
            $creacion = Carbon::parse($a->fecha_creacion);

            // Recoge pedido
            $filas[] = $this->fila(
                $a->id_asignacion, 'retiro_comercio', $a->lat_sucursal, $a->lng_sucursal,
                'Pedido recogido en el comercio', $creacion->copy()->addMinutes(25), $now
            );

            if ($a->estado === 'completada') {
                // Repartidor entrega
                $filas[] = $this->fila(
                    $a->id_asignacion, 'entrega_cliente', $a->latitud_entrega, $a->longitud_entrega,
                    'Pedido entregado al cliente', Carbon::parse($a->fecha_entrega), $now
                );
            } else {
                // Repartidor en camino
                $filas[] = $this->fila(
                    $a->id_asignacion, 'ubicacion',
                    ($a->lat_sucursal + $a->latitud_entrega) / 2,
                    ($a->lng_sucursal + $a->longitud_entrega) / 2,
                    'En camino al cliente', $creacion->copy()->addMinutes(28), $now
                );
            }
        }

        DB::table('seguimiento_repartidor')->insert($filas);
    }

    private function fila($idAsignacion, $evento, $lat, $lng, $nota, $fecha, $now): array
    {
        return [
            'id_asignacion' => $idAsignacion,
            'evento'        => $evento,
            'latitud'       => round($lat, 7),
            'longitud'      => round($lng, 7),
            'nota'          => $nota,
            'registrado_en' => $fecha->min($now), 
            'created_at'    => $now,
            'updated_at'    => $now,
        ];
    }
}