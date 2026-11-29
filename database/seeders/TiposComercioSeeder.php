<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class TiposComercioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $tipos = [
            ['Restaurante','bi-shop'],
            ['Cafeteria', 'bi-cup-hot'],
            ['Farmacia', 'bi-capsule'],
            ['Supermercado','bi-cart'],
            ['Panaderia', 'bi-basket'],
            ['Licoreria','bi-cup-straw'],


        ];

        $filas = [];

        foreach ($tipos as [$nombre, $icono]){
            $filas[] = [
                'nombre' => $nombre,
                'icono' => $icono,
                'created_at' => $now,
                'updated_at' => $now,
            ];

        }

        DB::table('tipos_comercio')->insert($filas);
    }
}
