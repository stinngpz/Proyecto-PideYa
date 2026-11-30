<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RepartidoresSeeder extends Seeder
{
    public function run(): void
    {
        $faker = fake('es_ES');
        $now = now();

        // Centro de cada ciudad 
        $coordenadas = [
            'Tegucigalpa' => [14.0723, -87.1921],
            'San Pedro Sula' => [15.5042, -88.0250],
            'Danli' => [14.0333, -86.5833],
            'Comayagua' => [14.4500, -87.6333],
            'El Progreso' => [15.4000, -87.8000],
            'Puerto Cortes' => [15.8333, -87.9500],
            'Tela' => [15.7833, -87.4667],
            'Juticalpa' => [14.6667, -86.2167],
            'La Ceiba' => [15.7833, -86.7833],
            'Choluteca' => [13.3000, -87.1833],
            'Siguatepeque' => [14.6000, -87.8333],
            'Catacamas' => [14.8333, -85.9167],
            'Tocoa' => [15.6833, -86.0000],
            'Nacaome' => [13.5333, -87.4833],
            'Olanchito' => [15.4833, -86.5667],
            'Choloma' => [15.6167, -87.9500],
            'Villanueva' => [15.3167, -87.9833],
            'Santa Rosa de Copan' => [14.7667, -88.7833],
            'Trujillo' => [15.9167, -85.9500],
            'La Esperanza' => [14.3000, -88.1833],
            'La Lima' => [15.4333, -87.9167],
        ];

        $usuarios = DB::table('usuarios')->where('rol', 'repartidor')->pluck('id_usuario');

        $ciudades = DB::table('ciudades')->orderBy('id_ciudad')->get();
        $tegucigalpa = $ciudades->firstWhere('nombre', 'Tegucigalpa');
        $otras = $ciudades->where('nombre', '!=', 'Tegucigalpa')->values();

        $filas = [];

        foreach ($usuarios as $i => $idUsuario) {
            // Los primeros 5 en Tegucigalpa, los demás uno por ciudad
            if ($i < 5) {
                $ciudad = $tegucigalpa;
            } else {
                $ciudad = $otras[($i - 5) % $otras->count()];
            }

            // Una zona de esa ciudad
            $idZona = DB::table('zonas')
                ->where('id_ciudad', $ciudad->id_ciudad)
                ->inRandomOrder()
                ->value('id_zona');

            
            $centro = $coordenadas[$ciudad->nombre] ?? [14.8000, -86.6000];

            $filas[] = [
                'id_usuario'           => $idUsuario,
                'id_zona'              => $idZona,
                // "ocupado" lo pone PedidosSeeder solo a los que tienen un pedido en curso
                'estado'               => $faker->randomElement(['disponible', 'desconectado']),
                'latitud_actual'       => $centro[0] + $faker->randomFloat(4, -0.02, 0.02),
                'longitud_actual'      => $centro[1] + $faker->randomFloat(4, -0.02, 0.02),
                'ultima_actualizacion' => $now,
                'estado_aprobacion'    => 'aprobado',
                'created_at'           => $now,
                'updated_at'           => $now,
            ];
        }

        DB::table('repartidores')->insert($filas);

        // el repartidor demo trabaja en la zona del Restaurante Demo para poder probar las entregas
        $sucursalDemo = DB::table('sucursales')
            ->join('comercios', 'comercios.id_comercio', '=', 'sucursales.id_comercio')
            ->where('comercios.nombre', 'Restaurante Demo')
            ->first(['sucursales.id_zona', 'sucursales.latitud', 'sucursales.longitud']);

        if ($sucursalDemo) {
            DB::table('repartidores')
                ->where('id_usuario', DB::table('usuarios')->where('correo', 'repartidor@pideya.com')->value('id_usuario'))
                ->update([
                    'id_zona'         => $sucursalDemo->id_zona,
                    'estado'          => 'disponible',
                    'latitud_actual'  => $sucursalDemo->latitud,
                    'longitud_actual' => $sucursalDemo->longitud,
                ]);
        }
    }
}
