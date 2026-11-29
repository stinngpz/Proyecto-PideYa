<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SucursalesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = fake('es_ES');
        $now = now();
        $total = 28; //cantidad de sucursales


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

        //Esto aplica para comercios aprobados y activos
        $comercios = DB::table('comercios')
            ->where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', 1)
            ->orderBy('id_comercio')
            ->get(['id_comercio', 'nombre']);

        $zonas = DB::table('zonas')
            ->join('ciudades', 'ciudades.id_ciudad', '=', 'zonas.id_ciudad')
            ->select('zonas.id_zona', 'zonas.nombre as zona', 'ciudades.nombre as ciudad')
            ->get();

        $zonasSede  = $zonas->where('ciudad', 'Tegucigalpa')->values();
        $zonasOtras = $zonas->where('ciudad', '!=', 'Tegucigalpa')->values();

        if ($zonasSede->isEmpty() || $zonasOtras->isEmpty()) {
            throw new \RuntimeException('Faltan zonas: revisa que exista la ciudad "Tegucigalpa" y otras ciudades con zonas.');
        }

        $plan = [];
        foreach($comercios as $c){
            $plan[] = [$c,true];
        }

        $extras = $total - $comercios->count();
        for ($k = 0; $k < $extras; $k++){
            $plan[] = [$comercios[$k % $comercios->count()],false];
        }

        $referencias = ['La iglesia','el parque central','la gasolinera','el banco','la escuela','el mercado'];
        $puntos = ['Contiguo a','frente a','costado norte de','A una cuadra de '];

        $usadas = [];
        $filas = [];

        foreach ($plan as [$c, $esPrincipal]){
            $candidatas = $esPrincipal ? $zonasSede : $zonasOtras;
            $disponibles = $candidatas->reject(
               fn ($z) => in_array($z->id_zona, $usadas[$c->id_comercio] ?? [])
            );
            $zona = ($disponibles->isEmpty() ? $candidatas : $disponibles)->random();
            $usadas[$c->id_comercio][] = $zona->id_zona;

            $base = $coordenadas[$zona->ciudad] ?? [14.8000, -86.6000];

            $filas[] = [
                'id_comercio' => $c->id_comercio,
                'id_zona'     => $zona->id_zona,
                'nombre'      => "{$c->nombre} - {$zona->zona} ({$zona->ciudad})",
                'direccion'   => $faker->randomElement($puntos) . ' ' . $faker->randomElement($referencias)
                                 . ", {$zona->zona}, {$zona->ciudad}",
                'latitud'     => round($base[0] + $faker->randomFloat(4, -0.02, 0.02), 7),
                'longitud'    => round($base[1] + $faker->randomFloat(4, -0.02, 0.02), 7),
                'telefono'    => '2' . $faker->numerify('#######'),
                'esta_activa' => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        DB::table('sucursales')->insert($filas);
    }
}
