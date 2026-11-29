<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DetallePedidoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $pedidos = DB::table('pedidos')
            ->orderBy('id_pedido')
            ->get(['id_pedido', 'id_comercio', 'tarifa_envio', 'propina']);

        $filas = [];

        foreach ($pedidos as $i => $p) {
            $productos = DB::table('comercio_productos')
            ->join('productos', 'productos.id_producto', '=', 'comercio_productos.id_producto')
            ->leftJoin('grupos_opciones', 'grupos_opciones.id_comercio_producto', '=', 'comercio_productos.id_comercio_producto')
            ->where('comercio_productos.id_comercio', $p->id_comercio)
            ->where('comercio_productos.esta_disponible', 1)
            ->orderByRaw('grupos_opciones.id_grupo IS NULL') 
            ->inRandomOrder()
            ->limit($i < 5 ? 2 : 1)
            ->get(['comercio_productos.id_comercio_producto', 'comercio_productos.precio', 'productos.nombre']);

            $subtotal = 0;

            foreach ($productos as $prod) {
                $cantidad = rand(1, 3);
                $linea = round($prod->precio * $cantidad, 2);
                $subtotal += $linea;

                $filas[] = [
                    'id_pedido'            => $p->id_pedido,
                    'id_comercio'          => $p->id_comercio,
                    'id_comercio_producto' => $prod->id_comercio_producto,
                    'id_oferta'            => null,
                    'nombre_producto'      => $prod->nombre,
                    'cantidad'             => $cantidad,
                    'precio_normal'        => $prod->precio,
                    'precio_oferta'        => null,
                    'subtotal_linea'       => $linea,
                    'notas_comercio'       => null,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            }

           
            $base = round($subtotal / 1.15, 2);

            DB::table('pedidos')->where('id_pedido', $p->id_pedido)->update([
                'subtotal'     => $subtotal,
                'base_gravada' => $base,
                'isv'          => round($subtotal - $base, 2),
                'total'        => $subtotal + $p->tarifa_envio + $p->propina,
            ]);
        }

        DB::table('detalle_pedido')->insert($filas);
    }
}