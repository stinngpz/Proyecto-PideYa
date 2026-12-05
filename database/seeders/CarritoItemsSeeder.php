<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CarritoItemsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $carritos = DB::table('carritos')->orderBy('id_carrito')->get(['id_carrito', 'id_comercio']);

        $conGrupos = DB::table('grupos_opciones')->pluck('id_comercio_producto')->all();

        $filas = [];

        foreach ($carritos as $i => $c) {
            $disponibles = DB::table('comercio_productos')
                ->where('id_comercio', $c->id_comercio)
                ->where('esta_disponible', 1)
                ->pluck('id_comercio_producto');

            // 2 productos por carrito (3 en el primero), con prioridad a los que tienen opciones
            $productos = $disponibles->filter(fn ($id) => in_array($id, $conGrupos))->shuffle()
                ->concat($disponibles->reject(fn ($id) => in_array($id, $conGrupos))->shuffle())
                ->take($i === 0 ? 3 : 2);

            foreach ($productos as $idProducto) {
                $filas[] = [
                    'id_carrito'           => $c->id_carrito,
                    'id_comercio'          => $c->id_comercio,
                    'id_comercio_producto' => $idProducto,
                    'cantidad'             => rand(1, 3),
                    'id_oferta'            => null,
                    'notas_comercio'       => null,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            }
        }

        DB::table('carrito_items')->insert($filas);
    }
}