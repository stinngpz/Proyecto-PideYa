<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PostulacionesPedidoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $ciudadDeZona = DB::table('zonas')->pluck('id_ciudad', 'id_zona');

        $repartidores = DB::table('repartidores')
            ->where('estado_aprobacion', 'aprobado')
            ->get(['id_repartidor', 'id_zona']);

        // Cada pedido que ya tuvo repartidor pasó por la ventana de postulaciones
        $asignaciones = DB::table('asignaciones_pedido')
            ->join('pedidos', 'pedidos.id_pedido', '=', 'asignaciones_pedido.id_pedido')
            ->join('sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->whereIn('asignaciones_pedido.estado', ['aceptada', 'completada'])
            ->orderBy('asignaciones_pedido.id_pedido')
            ->get(['asignaciones_pedido.id_pedido', 'asignaciones_pedido.id_repartidor', 'asignaciones_pedido.fecha_asignacion', 'sucursales.id_zona']);

        $filas = [];

        foreach ($asignaciones as $a) {
            $momento = Carbon::parse($a->fecha_asignacion);
            $ganadorKm = rand(5, 30) / 10;

            // El que se llevó el pedido: el más cercano a la sucursal
            $filas[] = [
                'id_pedido'     => $a->id_pedido,
                'id_repartidor' => $a->id_repartidor,
                'distancia_km'  => $ganadorKm,
                'estado'        => 'ganador',
                'postulado_en'  => $momento->copy()->subSeconds(rand(2, 20)),
                'created_at'    => $now,
                'updated_at'    => $now,
            ];

            // Otros de la misma ciudad que también aceptaron, pero estaban más lejos
            $ciudad = $ciudadDeZona[$a->id_zona] ?? null;
            $otros = $repartidores
                ->where('id_repartidor', '!=', $a->id_repartidor)
                ->filter(fn ($r) => ($ciudadDeZona[$r->id_zona] ?? null) === $ciudad)
                ->shuffle()
                ->take(rand(1, 2));

            foreach ($otros as $otro) {
                $filas[] = [
                    'id_pedido'     => $a->id_pedido,
                    'id_repartidor' => $otro->id_repartidor,
                    'distancia_km'  => $ganadorKm + rand(5, 40) / 10,
                    'estado'        => 'descartado',
                    'postulado_en'  => $momento->copy()->subSeconds(rand(1, 20)),
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
        }

        DB::table('postulaciones_pedido')->insert($filas);
    }
}
