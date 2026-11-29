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
            'Extras' => [['Queso extra', 15], ['Tocino', 20], ['Salsa extra', 10]],
        ];

        $grupos = DB::table('grupos_opciones')->get(['id_grupo', 'nombre']);

        $filas = [];

        foreach ($grupos as $g) {
            foreach ($opciones[$g->nombre] as [$nombre, $precio]) {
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