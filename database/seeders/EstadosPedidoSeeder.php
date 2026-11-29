<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class EstadosPedidoSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $now = now();


        $estados = [
            'Pendiente',          //id 1 ya que es predeterminado
            'Confirmado',
            'En preparación',
            'Listo para retiro',
            'En camino',
            'Entregado',
            'Cancelado',
        ];

        $filas = [];

        foreach ($estados as $i => $nombre) {
            $filas[] = [
                'nombre'     => $nombre,
                'orden'      => $i + 1, 
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('estados_pedido')->insert($filas);
    }
}
