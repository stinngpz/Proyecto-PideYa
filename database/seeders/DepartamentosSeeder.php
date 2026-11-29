<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB; 

class DepartamentosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $departamentos = [
            ['Comida rapida', 'bi-basket2'],
            ['Bebidas','bi-cup-straw'],
            ['Postres','bi-cake2'],
            ['Carnes','bi-fire'],
            ['Mariscos', 'bi-fish'],
            ['Pizza','bi-pizza'],
            ['Desayunos','bi-egg-fried'],
            ['Saludable','bi-heart-pulse'],
            ['Sopas','bi-soup'],
            ['Sandwiches','bi-sandwich'],
            ['Pollo','bi-chicken'],
            ['Tacos','bi-taco'],
            ['Sushi','bi-sushi'],
            ['Panaderia','bi-bread-slice'],
            ['Snacks','bi-bag'],
            ['Medicina', 'bi-capsule'],
            ['Licores','bi-alcohol'],
            ['Helados','bi-ice-cream'],
            ['Cafe','bi-coffee'],
            ['Hamburguesas','bi-burger'],

        ];

        $filas = [];

        foreach($departamentos as $i => [$nombre, $icono]) {
            $filas[] = [

            'nombre' => $nombre,
            'icono' => $icono,
            'orden' => $i + 1,
            'activo' => true,
            'created_at' => $now,
            'updated_at'=> $now,
            ];
        }

        DB::table('departamentos')->insert($filas);
    }
}
