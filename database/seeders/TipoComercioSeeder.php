<?php

namespace Database\Seeders;

use App\Models\TipoComercio;
use Illuminate\Database\Seeder;

class TipoComercioSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // nombre => [icono, grupo]
        $tipos = [
            'Restaurantes'  => ['restaurante', 'restaurante'],
            'Supermercados' => ['supermercado', 'tienda'],
            'Farmacias'     => ['farmacia', 'tienda'],
            'Tiendas'       => ['tienda', 'tienda'],
            'Bebidas'       => ['bebidas', 'tienda'],
            'Mascotas'      => ['mascotas', 'tienda'],
        ];

        foreach ($tipos as $nombre => [$icono, $grupo]) {
            TipoComercio::updateOrCreate(['nombre' => $nombre], ['icono' => $icono, 'grupo' => $grupo]);
        }
    }
}