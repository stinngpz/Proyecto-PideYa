<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DireccionesSeeder extends Seeder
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

        $clientes = DB::table('usuarios')->where('rol', 'cliente')->pluck('id_usuario');

        $zonas = DB::table('zonas')
            ->join('ciudades', 'ciudades.id_ciudad', '=', 'zonas.id_ciudad')
            ->select('zonas.id_zona', 'ciudades.nombre as ciudad')
            ->orderBy('zonas.id_zona')
            ->get();

        $referencias = [
            'Frente a la pulpería',
            'Contiguo a la iglesia',
            'Cerca del parque',
            'Al lado de la escuela',
        ];

        $filas = [];

        foreach ($clientes as $i => $idCliente) {
            // Una zona distinta para cada cliente
            $zona = $zonas[$i % $zonas->count()];
            $centro = $coordenadas[$zona->ciudad] ?? [14.8000, -86.6000];

            // Los primeros 3 clientes tienen dos direcciones
            $nombres = $i < 3 ? ['Casa', 'Trabajo'] : ['Casa'];

            foreach ($nombres as $j => $nombre) {
                $filas[] = [
                    'id_usuario'        => $idCliente,
                    'id_zona'           => $zona->id_zona,
                    'nombre'            => $nombre,
                    'latitud_envio'     => $centro[0] + $faker->randomFloat(4, -0.02, 0.02),
                    'longitud_envio'    => $centro[1] + $faker->randomFloat(4, -0.02, 0.02),
                    'detalle_calle'     => 'Calle ' . rand(1, 20) . ', casa #' . rand(1, 99),
                    'referencia'        => $faker->randomElement($referencias),
                    'es_predeterminada' => $j === 0, 
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ];
            }
        }

        DB::table('direcciones')->insert($filas);

        // el cliente demo vive a unos 2 km del Restaurante Demo para poder probar el seguimiento
        $sucursalDemo = DB::table('sucursales')
            ->join('comercios', 'comercios.id_comercio', '=', 'sucursales.id_comercio')
            ->where('comercios.nombre', 'Restaurante Demo')
            ->first(['sucursales.id_zona', 'sucursales.latitud', 'sucursales.longitud']);

        if ($sucursalDemo) {
            DB::table('direcciones')
                ->where('id_usuario', DB::table('usuarios')->where('correo', 'cliente@pideya.com')->value('id_usuario'))
                ->update([
                    'id_zona'        => $sucursalDemo->id_zona,
                    'latitud_envio'  => $sucursalDemo->latitud - 0.012,
                    'longitud_envio' => $sucursalDemo->longitud - 0.014,
                ]);
        }
    }
}