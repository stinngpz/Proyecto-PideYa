<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB; 

class CategoriasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $departamentos = DB::table('departamentos')->pluck('id_departamento','nombre');

        $categorias = [
            'Comida rapida' => ['Chicken fingers y papas'],
            'Bebidas' => ['Bubble tea','Smoothies'],
            'Postres' => ['Cheesecakes y Donas'],
            'Carnes'=>['Res','Cerdo'],
            'Mariscos'=>['Pescado y Camarones'],
            'Pizza'=>['Pizzas clasicas','Pizzas especiales'],
            'Desayunos'=>['Desayunos tipicos','Panqueques y waffles'],
            'Saludable'=>['Ensaladas y bowls'],
            'Sopas'=>['Sopas tradicionales','Sopa de entrada'],
            'Sandwiches'=>['Sandwiches y wraps'],
            'Pollo'=>['Pollo frito','Pollo asado'],
            'Tacos'=>['Tacos de res','Tacos de pollo'],
            'Sushi'=>['Rolls y sashimi'],
            'Panaderia'=>['Panes y reposteria'],
            'Snacks'=>['Churros españoles','Buldak ramen esquite'],
            'Medicina'=>['Medicamentos','Cuidado personal'],
            'Licores'=>['Cervezas','Vinos y licores'],
            'Helados'=>['Helados artesanales'],
            'Cafe'=>['Cafe y te'],
            'Hamburguesas'=>['Hamburguesas senciallas','Hamburguesas dobles'],
        ];

        $filas = [];

        foreach($categorias as $nombreDepto => $lista){
            foreach($lista as $i => $nombreCategoria){
                $filas[] = [
                    'id_departamento' => $departamentos[$nombreDepto],
                    'nombre' => $nombreCategoria,
                    'orden' => $i + 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

            }
        }
        DB::table('categorias')->insert($filas);

    }
}
