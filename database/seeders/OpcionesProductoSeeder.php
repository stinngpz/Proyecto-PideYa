<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OpcionesProductoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        
        $opciones = [
            'Tamaño' => [['Pequeño', 0], ['Mediano', 20], ['Grande', 40]],
            'Refresco' => [['Pequeño 600 ml', 0], ['Mediano 1 litro', 15], ['Grande 2 litros', 35]],
            'Extras' => [['Queso extra', 15], ['Tocino', 20], ['Salsa extra', 10]],
        ];

        $grupos = DB::table('grupos_opciones')
            ->join('comercio_productos', 'comercio_productos.id_comercio_producto', '=', 'grupos_opciones.id_comercio_producto')
            ->join('productos', 'productos.id_producto', '=', 'comercio_productos.id_producto')
            ->get(['grupos_opciones.id_grupo', 'grupos_opciones.nombre', 'productos.nombre as producto']);

        $filas = [];

        foreach ($grupos as $g) {
            // El tamaño del refresco va en mililitros y litros, no en pequeño/mediano/grande genérico
            $lista = $g->nombre === 'Tamaño' && str_starts_with($g->producto, 'Refresco') ? $opciones['Refresco'] : $opciones[$g->nombre];

            foreach ($lista as [$nombre, $precio]) {
                $filas[] = [
                    'id_grupo'         => $g->id_grupo,
                    'nombre'           => $nombre,
                    'precio_adicional' => $precio,
                    'esta_disponible'  => 1,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ];
            }
        }

        DB::table('opciones_producto')->insert($filas);
    }
}