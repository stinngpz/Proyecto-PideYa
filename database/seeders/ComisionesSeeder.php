<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ComisionesSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();


        $pedidos = DB::table('pedidos')
            ->join('comercios', 'comercios.id_comercio', '=', 'pedidos.id_comercio')
            ->join('estados_pedido', 'estados_pedido.id_estado', '=', 'pedidos.id_estado')
            ->where('estados_pedido.nombre', '!=', 'Cancelado')
            ->get(['pedidos.id_pedido', 'pedidos.subtotal', 'comercios.porcentaje_comision']);

        $filas = [];

        foreach ($pedidos as $p) {
            $filas[] = [
                'id_pedido'      => $p->id_pedido,
                'porcentaje'     => $p->porcentaje_comision,
                'base_comision'  => $p->subtotal,
                'monto_comision' => round($p->subtotal * $p->porcentaje_comision / 100, 2),
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        DB::table('comisiones')->insert($filas);
    }
}