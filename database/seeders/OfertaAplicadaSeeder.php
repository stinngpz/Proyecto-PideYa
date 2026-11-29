<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfertaAplicadaSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $ofertas = DB::table('ofertas')->where('activa', 1)->orderBy('id_oferta')->get();

        
        $cobertura = DB::table('oferta_productos')->get()
            ->groupBy('id_oferta')
            ->map(fn ($f) => $f->pluck('id_comercio_producto'));

        $pedidos = DB::table('pedidos')->orderBy('id_pedido')->get()->keyBy('id_pedido');

        $filas = [];
        $descuentos = []; 

        foreach ($pedidos as $p) {
            $lineas = DB::table('detalle_pedido')
                ->where('id_pedido', $p->id_pedido)
                ->get(['id_comercio_producto', 'subtotal_linea']);

            $yaTieneGeneral = false;

            foreach ($ofertas as $o) {
                
                if ($p->fecha_creacion < $o->fecha_inicio || $p->fecha_creacion > $o->fecha_fin) {
                    continue;
                }
                
                if ($o->id_comercio !== null && $o->id_comercio != $p->id_comercio) {
                    continue;
                }
               
                if ($p->subtotal < $o->monto_minimo) {
                    continue;
                }

                if ($o->id_comercio === null) {
                    
                    if ($yaTieneGeneral) {
                        continue;
                    }
                    $base = (float) $p->subtotal;
                } else {
                   
                    $base = (float) $lineas
                        ->whereIn('id_comercio_producto', $cobertura[$o->id_oferta] ?? collect())
                        ->sum('subtotal_linea');
                    if ($base <= 0) {
                        continue;
                    }
                }

                $monto = $o->tipo_descuento === 'porcentaje'
                    ? round($base * $o->descuento / 100, 2)
                    : min((float) $o->descuento, $base);

                if ($o->id_comercio === null) {
                    $yaTieneGeneral = true;
                }

                $filas[] = [
                    'id_oferta'       => $o->id_oferta,
                    'id_pedido'       => $p->id_pedido,
                    'monto_descuento' => $monto,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
                $descuentos[$p->id_pedido] = ($descuentos[$p->id_pedido] ?? 0) + $monto;
            }
        }

        if (empty($filas)) {
            return;
        }

        DB::table('oferta_aplicada')->insert($filas);

        
        foreach ($descuentos as $idPedido => $descuento) {
            $p = $pedidos[$idPedido];
            $neto = $p->subtotal - $descuento;
            $base = round($neto / 1.15, 2);

            DB::table('pedidos')->where('id_pedido', $idPedido)->update([
                'descuento'    => $descuento,
                'base_gravada' => $base,
                'isv'          => round($neto - $base, 2),
                'total'        => $neto + $p->tarifa_envio + $p->propina,
            ]);
        }
    }
}