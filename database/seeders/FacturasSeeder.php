<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class FacturasSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        
        $pedidos = DB::table('pedidos')
            ->join('pagos', 'pagos.id_pedido', '=', 'pedidos.id_pedido')
            ->join('comercios', 'comercios.id_comercio', '=', 'pedidos.id_comercio')
            ->join('usuarios', 'usuarios.id_usuario', '=', 'pedidos.id_cliente')
            ->whereIn('pagos.estado', ['pagado', 'reembolsado'])
            ->orderBy('pedidos.id_pedido')
            ->get([
                'pedidos.id_pedido', 'pedidos.id_comercio', 'pedidos.subtotal',
                'pedidos.tarifa_envio', 'pedidos.descuento', 'pedidos.base_gravada',
                'pedidos.isv', 'pedidos.propina', 'pedidos.total',
                'comercios.rtn as rtn_comercio',
                'usuarios.nombre', 'usuarios.apellido', 'usuarios.rtn_para_sar',
                'pagos.estado as estado_pago', 'pagos.fecha_pago',
            ]);

       
        $cais = DB::table('cai')->where('activo', 1)->get()->keyBy('id_cai');
        $contadores = $cais->pluck('correlativo_actual', 'id_cai')->all();
        $general = $cais->whereNull('id_comercio')->first();

        $filas = [];

        foreach ($pedidos as $p) {
            
            $cai = $cais->firstWhere('id_comercio', $p->id_comercio) ?? $general;

            if (!$cai) {
                throw new \RuntimeException("No hay CAI para el comercio {$p->id_comercio}");
            }

          
            $numero = ++$contadores[$cai->id_cai];
            $correlativo = $cai->establecimiento . $cai->punto_emision . $cai->tipo_documento
                . str_pad($numero, 8, '0', STR_PAD_LEFT); 

            $tieneRtn = $p->rtn_para_sar !== null;

            $filas[] = [
                'id_pedido'          => $p->id_pedido,
                'id_cai'             => $cai->id_cai,
                'numero_cai'         => $cai->numero_cai,
                'correlativo'        => $correlativo,
                'rtn_cliente'        => $p->rtn_para_sar,
                'nombre_cliente'     => $tieneRtn ? $p->nombre . ' ' . $p->apellido : 'Consumidor Final',
                'rtn_comercio'       => $p->rtn_comercio,
                'importe_comida'     => $p->subtotal,
                'importe_envio'      => $p->tarifa_envio,
                'descuento'          => $p->descuento,
                'importe_gravado_15' => $p->base_gravada,
                'importe_exento'     => 0,
                'importe_exonerado'  => 0,
                'isv_15'             => $p->isv,
                'propina'            => $p->propina,
                'total'              => $p->total,
                'estado'             => $p->estado_pago === 'pagado' ? 'emitida' : 'anulada',
                'fecha_emision'      => $p->fecha_pago,
                'created_at'         => $now,
                'updated_at'         => $now,
            ];
        }

        DB::table('facturas')->insert($filas);

 
        foreach ($contadores as $idCai => $actual) {
            DB::table('cai')->where('id_cai', $idCai)->update(['correlativo_actual' => $actual]);
        }
    }
}