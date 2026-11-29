<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GruposOpcionesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Solo para productos de restaurantes
        $productos = DB::table('comercio_productos')
            ->join('comercios', 'comercios.id_comercio', '=', 'comercio_productos.id_comercio')
            ->join('tipos_comercio', 'tipos_comercio.id_tipo_comercio', '=', 'comercios.id_tipo_comercio')
            ->whereNotIn('tipos_comercio.nombre', ['Farmacia', 'Supermercado', 'Panaderia', 'Licoreria'])
            ->orderBy('comercio_productos.id_comercio_producto')
            ->limit(25)
            ->pluck('comercio_productos.id_comercio_producto');

        $filas = [];

        foreach ($productos as $i => $idComercioProducto) {
            if ($i % 2 === 0) {
                $filas[] = [
                    'id_comercio_producto' => $idComercioProducto,
                    'nombre'               => 'Tamaño',
                    'tipo'                 => 'unica',
                    'obligatorio'          => 1,
                    'max_opciones'         => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            } else {
                $filas[] = [
                    'id_comercio_producto' => $idComercioProducto,
                    'nombre'               => 'Extras',
                    'tipo'                 => 'multiple',
                    'obligatorio'          => 0,
                    'max_opciones'         => 3,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            }
        }

        DB::table('grupos_opciones')->insert($filas);
    }
}