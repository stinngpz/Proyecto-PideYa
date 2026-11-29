<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ConfiguracionTarifasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();

        $ciudades = DB::table('ciudades')->orderBy('id_ciudad')->get(['id_ciudad','nombre']);

        $tarifaSede = [25.00,6.00,2.00,20.00,4.00];
        $tarifaOtras = [40.00,9.00,1.50,12.00,6.00];

        $filas = [];

        //Tarifa general y sin ciudad, queda de respaldo.
        $filas[] = $this->fila(null, $tarifaOtras, $now);

        foreach($ciudades as $ciudad){

        $t= $ciudad->nombre === 'Tegucigalpa' ? $tarifaSede : $tarifaOtras;
        $filas[]= $this->fila($ciudad->id_ciudad,$t,$now);

        }

        DB::table('configuracion_tarifas')->insert($filas);
    }

    private function fila(?int $idCiudad, array $t, $now): array
    {
        return [
            'id_ciudad'              => $idCiudad,
            'tarifa_base'            => $t[0],
            'costo_por_km'           => $t[1],
            'km_incluidos'           => $t[2],
            'distancia_maxima_km'    => $t[3],
            'pago_repartidor_por_km' => $t[4],
            'activa'                 => 1,
            'created_at'             => $now,
            'updated_at'             => $now,
        ];

}

}
