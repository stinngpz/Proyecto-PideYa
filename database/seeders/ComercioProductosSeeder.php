<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComercioProductosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $porComercio = 3; // #d de productos por comercio

        // departamentos que vendera cada comercio 
        $mapa = [
            'Restaurante'  => ['Comida rapida', 'Carnes', 'Mariscos', 'Pizza', 'Desayunos', 'Saludable',
                               'Sopas', 'Sandwiches', 'Pollo', 'Tacos', 'Sushi', 'Hamburguesas'],
            'Cafeteria'    => ['Cafe', 'Bebidas', 'Postres', 'Desayunos', 'Panaderia'],
            'Farmacia'     => ['Medicina'],
            'Supermercado' => ['Panaderia', 'Carnes', 'Licores'],
            'Panaderia'    => ['Panaderia', 'Cafe', 'Postres'],
            'Licoreria'    => ['Licores'],
        ];

        // comercio con inventario
        $conStock = ['Farmacia', 'Supermercado', 'Licoreria'];


        $comercios = DB::table('comercios')
            ->join('tipos_comercio', 'tipos_comercio.id_tipo_comercio', '=', 'comercios.id_tipo_comercio')
            ->where('comercios.estado_aprobacion', 'aprobado')
            ->where('comercios.esta_activado', 1)
            ->get(['comercios.id_comercio', 'tipos_comercio.nombre as tipo']);

    
        $productos = DB::table('productos')
            ->join('categorias', 'categorias.id_categoria', '=', 'productos.id_categoria')
            ->join('departamentos', 'departamentos.id_departamento', '=', 'categorias.id_departamento')
            ->get(['productos.id_producto', 'departamentos.nombre as departamento']);

        $filas = [];

        foreach ($comercios as $c) {
            // Esto es para los demo 
            $departamentos = $mapa[$c->tipo] ?? $mapa['Restaurante'];

            $elegidos = $productos
                ->whereIn('departamento', $departamentos)
                ->shuffle()
                ->take($porComercio);


            foreach ($elegidos as $p) {
                $filas[] = [
                    'id_comercio'     => $c->id_comercio,
                    'id_producto'     => $p->id_producto,
                    'precio'          => rand(20, 200),
                    'foto'            => null,
                    'esta_disponible' => 1,
                    'stock'           => in_array($c->tipo, $conStock) ? rand(10, 100) : null,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ];
            }
        }

        DB::table('comercio_productos')->insert($filas);
    }
}