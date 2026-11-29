<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComerciosSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $faker = fake('es_ES');
        $now = now();


        //usuarios distintos por comercio
        $usuarios = DB:: table ('usuarios')
        ->where('rol','comercio')
        ->orderBy('id_usuario')
        ->pluck('id_usuario')
        ->values();

        $tipos = DB::table('tipos_comercio')->pluck('id_tipo_comercio','nombre');

        $descripciones = [
            'Restaurante' => 'Comida preparada al momento con ingredientes frescos y entrega rápida. ',
            'Cafeteria' => 'Café de la región, bebidas calientes y frías, y repostería del día.',
            'Farmacia' => 'Medicamentos, productos de cuidado personal y artículos de salud.',
            'Supermercado' => 'Frutas, verduras,carnes y productos para el hogar',
            'Panaderia' => 'Pan fresco, reposteria y productos horneados todos los días',
            'Licoreria' => 'Cervezas, vinos y licores nacionales e importados'
        ];


        $comercios = [
            ['Sabor Catracho','Restaurante'],
            ['Master Chicken','Restaurante'],
            ['Furiwa','Restaurante'],
            ['Little Caesars','Restaurante'],
            ['El Morito','Restaurante'],
            ['El Pinche','Restaurante'],
            ['Nichas Burger','Restaurante'],
            ['So Sushi','Restaurante','suspendido'],
            ['Espresso Americano','Cafeteria'],
            ['La Vie en France','Cafeteria'],
            ['Farmacia El Ahorro','Farmacia'],
            ['Farmacia Siman','Farmacia'],
            ['Farmacia Kielsa','Farmacia'],
            ['La Colonia','Supermercado'],
            ['Super coop','Supermercado'],
            ['Super Express 24','Supermercado','rechazado'],
            ['Panaderia Panymas','Panaderia'],
            ['Licoreria vinosymas','Licoreria'],
            ['LicorstoreLuna','Licoreria'],
            ['Grano de Oro','Panaderia','rechazado']
        ];

        $filas = [];


        foreach($comercios as $i => $c){
            $nombre = $c[0];
            $tipo = $c[1];
            $estado = $c[2] ?? 'aprobado';
            $aprobado = $estado === 'aprobado';


            $filas[] = [
                'id_usuario'          => $usuarios[$i],
                'id_tipo_comercio'    => $tipos[$tipo],
                'nombre'              => $nombre,
                'rtn'                 => $faker->unique()->numerify('0801##########'), 
                'descripcion'         => $descripciones[$tipo],
                'logo'                => null,
                'banner'              => null,
                'tiempo_promedio_min' => $faker->randomElement([15, 20, 25, 30, 40, 45, 60]),
                'costo_delivery_base' => $faker->randomElement([0, 20, 25, 30, 35]),
                'porcentaje_comision' => $faker->randomElement([10, 12, 15, 15, 18]),
                'estado_aprobacion'   => $estado,
                'esta_activado'       => $aprobado ? 1 : 0,
                'calificacion'        => $aprobado ? $faker->randomFloat(2, 3.5, 5) : 0,
                'created_at'          => $now,
                'updated_at'          => $now,

            ];
        }

        DB::table('comercios')->insert($filas);
    }
}
