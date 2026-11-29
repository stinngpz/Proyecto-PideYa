<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PagosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $pedidos = DB::table('pedidos')
            ->join('estados_pedido', 'estados_pedido.id_estado', '=', 'pedidos.id_estado')
            ->orderBy('pedidos.id_pedido')
            ->get(['pedidos.id_pedido', 'pedidos.total', 'pedidos.fecha_creacion', 'estados_pedido.nombre as estado']);

        $filas = [];

        foreach ($pedidos as $i => $p) {
            if ($p->estado === 'Pendiente') {
                $estado = 'pendiente';
            } elseif ($p->estado === 'Cancelado') {
                $estado = 'reembolsado';
            } else {
                $estado = 'pagado';
            }

            // Pagos ya cobrados
            $cobrado = $estado !== 'pendiente';

            $filas[] = [
                'id_pedido'      => $p->id_pedido,
                'id_cupon'       => null,
                'metodo'         => $i % 2 === 0 ? 'tarjeta' : 'simulado',
                'monto'          => $p->total,
                'transaccion_id' => $cobrado ? 'TX' . str_pad($p->id_pedido, 8, '0', STR_PAD_LEFT) : null,
                'estado'         => $estado,
                'fecha_pago'     => $cobrado ? Carbon::parse($p->fecha_creacion)->addMinutes(2) : null,
                'created_at'     => $now,
                'updated_at'     => $now,
            ];
        }

        DB::table('pagos')->insert($filas);
    }
}