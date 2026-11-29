<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class HorariosSucursalSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $dias = ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'];

    
        $horas = [
            'Restaurante'  => ['10:00:00', '22:00:00', '20:00:00'],
            'Cafeteria'    => ['07:00:00', '19:00:00', '17:00:00'],
            'Farmacia'     => ['07:00:00', '21:00:00', '18:00:00'],
            'Supermercado' => ['07:00:00', '21:00:00', '19:00:00'],
            'Panaderia'    => ['06:00:00', '18:00:00', '14:00:00'],
            'Licoreria'    => ['10:00:00', '23:00:00', '21:00:00'],
        ];

        
        $sucursales = DB::table('sucursales')
            ->join('comercios', 'comercios.id_comercio', '=', 'sucursales.id_comercio')
            ->join('tipos_comercio', 'tipos_comercio.id_tipo_comercio', '=', 'comercios.id_tipo_comercio')
            ->get(['sucursales.id_sucursal', 'tipos_comercio.nombre as tipo']);

        $filas = [];

        foreach ($sucursales as $s) {
            //Para demos
            $h = $horas[$s->tipo] ?? $horas['Restaurante'];

            foreach ($dias as $dia) {
                $filas[] = [
                    'id_sucursal'   => $s->id_sucursal,
                    'dia_semana'    => $dia,
                    'hora_apertura' => $h[0],
                    'hora_cierre'   => $dia === 'domingo' ? $h[2] : $h[1],
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ];
            }
        }

        DB::table('horarios_sucursal')->insert($filas);
    }
}
