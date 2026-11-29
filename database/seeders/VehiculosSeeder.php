<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VehiculosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $catalogo = [
            'moto' => [['Honda', 'CG 125'], ['Yamaha', 'YBR 125'], ['Suzuki', 'GN 125'], ['Bajaj', 'Boxer 150']],
            'carro' => [['Toyota', 'Corolla'], ['Nissan', 'Sentra'], ['Hyundai', 'Accent']],
            'camioneta' => [['Toyota', 'Hilux'], ['Nissan', 'Frontier'], ['Mitsubishi', 'L200']],
        ];

        $patron = ['moto', 'moto', 'moto', 'carro', 'camioneta'];

        $repartidores = DB::table('repartidores')->orderBy('id_repartidor')->pluck('id_repartidor');

        $filas = [];

        foreach ($repartidores as $i => $idRepartidor) {
            $tipo = $patron[$i % 5];
            $opciones = $catalogo[$tipo];
            $vehiculo = $opciones[$i % count($opciones)];

            $filas[] = [
                'id_repartidor' => $idRepartidor,
                'placa'         => 'HAA-' . str_pad($i + 1, 4, '0', STR_PAD_LEFT), 
                'marca'         => $vehiculo[0],
                'modelo'        => $vehiculo[1],
                'tipo_vehiculo' => $tipo,
                'created_at'    => $now,
                'updated_at'    => $now,
            ];
        }

        DB::table('vehiculos')->insert($filas);
    }
}