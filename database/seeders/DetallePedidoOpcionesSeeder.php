<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DetallePedidoOpcionesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $lineas = DB::table('detalle_pedido')
            ->get(['id_detalle', 'id_comercio_producto', 'cantidad', 'precio_normal']);

        $filas = [];
        $adicionales = []; 

        foreach ($lineas as $l) {
            
            $grupos = DB::table('grupos_opciones')
                ->where('id_comercio_producto', $l->id_comercio_producto)
                ->get();

            foreach ($grupos as $g) {
                $opciones = DB::table('opciones_producto')
                    ->where('id_grupo', $g->id_grupo)
                    ->where('esta_disponible', 1)
                    ->get(['id_opcion', 'nombre', 'precio_adicional']);

            
                $cuantas = $g->tipo === 'unica' ? 1 : min(2, $g->max_opciones ?? 2);

                foreach ($opciones->shuffle()->take($cuantas) as $o) {
                    $filas[] = [
                        'id_detalle'       => $l->id_detalle,
                        'id_opcion'        => $o->id_opcion,
                        'nombre_opcion'    => $o->nombre,           
                        'precio_adicional' => $o->precio_adicional, 
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ];
                    $adicionales[$l->id_detalle] = ($adicionales[$l->id_detalle] ?? 0) + $o->precio_adicional;
                }
            }
        }

        if (empty($filas)) {
            return;
        }

        DB::table('detalle_pedido_opciones')->insert($filas);

        
        foreach ($lineas as $l) {
            if (isset($adicionales[$l->id_detalle])) {
                DB::table('detalle_pedido')
                    ->where('id_detalle', $l->id_detalle)
                    ->update([
                        'subtotal_linea' => round($l->cantidad * ($l->precio_normal + $adicionales[$l->id_detalle]), 2),
                    ]);
            }
        }

        
        $subtotales = DB::table('detalle_pedido')
            ->select('id_pedido', DB::raw('SUM(subtotal_linea) as subtotal'))
            ->groupBy('id_pedido')
            ->get();

        $pedidos = DB::table('pedidos')->get(['id_pedido', 'tarifa_envio', 'propina'])->keyBy('id_pedido');

        foreach ($subtotales as $s) {
            $p = $pedidos[$s->id_pedido];
            $base = round($s->subtotal / 1.15, 2); 

            DB::table('pedidos')->where('id_pedido', $s->id_pedido)->update([
                'subtotal'     => $s->subtotal,
                'base_gravada' => $base,
                'isv'          => round($s->subtotal - $base, 2),
                'total'        => $s->subtotal + $p->tarifa_envio + $p->propina,
            ]);
        }
    }
}