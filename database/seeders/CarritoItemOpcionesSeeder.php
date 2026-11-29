<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CarritoItemOpcionesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $items = DB::table('carrito_items')->get(['id_item', 'id_comercio_producto']);

        $filas = [];

        foreach ($items as $item) {
            // Grupos de opciones del producto 
            $grupos = DB::table('grupos_opciones')
                ->where('id_comercio_producto', $item->id_comercio_producto)
                ->get();

            foreach ($grupos as $g) {
                // Opciones 
                $opciones = DB::table('opciones_producto')
                    ->where('id_grupo', $g->id_grupo)
                    ->where('esta_disponible', 1)
                    ->pluck('id_opcion');

                
                $cuantas = $g->tipo === 'unica' ? 1 : rand(1, min(2, $g->max_opciones ?? 2));

                foreach ($opciones->shuffle()->take($cuantas) as $idOpcion) {
                    $filas[] = [
                        'id_carrito_item' => $item->id_item,
                        'id_opcion'       => $idOpcion,
                        'created_at'      => $now,
                        'updated_at'      => $now,
                    ];
                }
            }
        }

        DB::table('carrito_item_opciones')->insert($filas);
    }
}