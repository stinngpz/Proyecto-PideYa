<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ZonasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $ciudades = DB::table('ciudades')->pluck('id_ciudad','nombre');

        $zonas = [
            'Tegucigalpa'=>['Colonia Palmira', 'Lomas del Guijarro', 'Colonia Kennedy',
                'Colonia Miraflores', 'Colonia Las Colinas', 'Comayagüela',],
            'San Pedro Sula'=>['Barrio Guamilito', 'Barrio Suyapa', 'Jardines del Valle',],
            'Danli'=>['Centro',],
            'Comayagua'=>['Centro',],
            'El Progreso'=>['Zona Norte',],
            'Puerto Cortes'=>['Zona Sur',],
            'Tela'=>['Bulevar Costero'],
            'Juticalpa'=>['Barrio El Centro'],
            'La Ceiba'=>['Zona Norte',],
            'Choluteca'=>['Barrio Alegria',],
            'Siguatepeque'=>['Barrio Suyapita',],
            'Catacamas'=>['Las Flores',],
            'Tocoa'=>['La Concepción',],
            'Nacaome'=>['Centro',],
            'Olanchito'=>['Centro',],
            'Choloma'=>['Centro',],
            'Villanueva'=>['Centro',],
            'Santa Rosa de Copan'=>['Centro',],
            'Trujillo'=>['Barrio Cristales',],
            'La Esperanza'=>['Residencial Los Helechos'],
            'La Lima' =>['Lima Vieja'],

        ];

        $filas = [];

        foreach($zonas as $nombreCiudad => $listaZonas){
            foreach($listaZonas as $nombreZona){
                $filas[] = [
                    'nombre' => $nombreZona,
                    'id_ciudad' => $ciudades[$nombreCiudad],
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        DB::table('zonas')->insert($filas);
    }
}
