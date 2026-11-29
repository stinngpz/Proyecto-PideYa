<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class CarritoItemsSeeder extends Seeder
{
    public function run(): void
    {
        
        $carritos = DB::table('carritos')->select('id_carrito', 'id_comercio')->get();
        $comercioProductos = DB::table('comercio_productos')->select('id_comercio_producto', 'id_comercio')->get();

        
        if ($carritos->isEmpty() || $comercioProductos->isEmpty()) {
            return;
        }

        
        for ($i = 1; $i <= 25; $i++) {
            $carrito = $carritos->random();
            $producto = $comercioProductos->where('id_comercio', $carrito->id_comercio)->random();

            if (!$producto) {
                continue;
            }

            DB::table('carrito_items')->insert([
                'id_carrito'           => $carrito->id_carrito,
                'id_comercio'          => $carrito->id_comercio,
                'id_comercio_producto' => $producto->id_comercio_producto,
                'cantidad'             => rand(1, 3), 
                'id_oferta'            => null,       
                'notas_comercio'       => 'Item de prueba ' . $i,
                'created_at'           => Carbon::now(),
                'updated_at'           => Carbon::now(),
            ]);
        }
    }
}