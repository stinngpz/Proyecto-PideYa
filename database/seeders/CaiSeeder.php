<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CaiSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Solo comercios aprobados y activados
        $comercios = DB::table('comercios')
            ->where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', 1)
            ->pluck('id_comercio')
            ->all();

        // CAI de la plataforma (sin comercio); con los comercios activos suman 20 o más
        for ($k = 0; $k < 4; $k++) {
            $comercios[] = null;
        }

        $filas = [];

        foreach ($comercios as $i => $idComercio) {
            $n = $i + 1;

            $filas[] = [
                'id_comercio'          => $idComercio,
                'numero_cai'           => 'A1B2C3-D4E5F6-A7B8C9-D0E1F2-A3B4C5-' . str_pad($n, 2, '0', STR_PAD_LEFT),
                'establecimiento'      => '000',
                'punto_emision'        => str_pad($n, 3, '0', STR_PAD_LEFT),
                'tipo_documento'       => '01',
                'rango_inicial'        => 1,
                'rango_final'          => 500,
                'correlativo_actual'   => 0,
                'fecha_limite_emision' => $now->copy()->addYear()->toDateString(),
                'activo'               => 1,
                'fecha_registro'       => $now,
                'created_at'           => $now,
                'updated_at'           => $now,
            ];
        }

        DB::table('cai')->insert($filas);
    }
}
