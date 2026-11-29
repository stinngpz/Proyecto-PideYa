<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB; 

class CiudadesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $ciudades = [
            'Tegucigalpa','San Pedro Sula', 'Danli', 'Comayagua', 'El Progreso','Puerto Cortes',
            'Tela', 'Juticalpa','La Ceiba','Choluteca','Siguatepeque','Catacamas','Tocoa','Nacaome',
            'Olanchito','Choloma','Villanueva','Santa Rosa de Copan','Trujillo','La Esperanza','La Lima',
        ];

        $filas = [];

        foreach ($ciudades as $nombre){
            $filas[] = [
                'nombre' => $nombre,
                'activo' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }
        DB::table('ciudades')->insert($filas);
    }
}
