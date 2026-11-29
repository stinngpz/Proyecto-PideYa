<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PedidosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $estados = DB::table('estados_pedido')->pluck('id_estado', 'nombre');

        
        $sucursales = DB::table('sucursales')
            ->join('comercios', 'comercios.id_comercio', '=', 'sucursales.id_comercio')
            ->join('zonas', 'zonas.id_zona', '=', 'sucursales.id_zona')
            ->where('comercios.estado_aprobacion', 'aprobado')
            ->where('comercios.esta_activado', 1)
            ->get(['sucursales.id_sucursal', 'sucursales.id_comercio', 'zonas.id_ciudad']);

        
        $direcciones = DB::table('direcciones')
            ->join('zonas', 'zonas.id_zona', '=', 'direcciones.id_zona')
            ->whereIn('zonas.id_ciudad', $sucursales->pluck('id_ciudad')->unique())
            ->get(['direcciones.*', 'zonas.id_ciudad']);

        
        $ciclo = ['Entregado', 'Entregado', 'Entregado', 'En camino',
                  'En preparación', 'Confirmado', 'Pendiente', 'Cancelado'];

        $filas = [];

        for ($i = 0; $i < 25; $i++) {
            $estado = $ciclo[$i % 8];

            
            $dir = $direcciones->random();
            $suc = $sucursales->where('id_ciudad', $dir->id_ciudad)->random();

            $entregado = $estado === 'Entregado';
            $cancelado = $estado === 'Cancelado';

            
            $creacion = ($entregado || $cancelado)
                ? $now->copy()->subDays(rand(1, 5))
                : $now->copy()->subMinutes(rand(5, 90));

            $filas[] = [
                'id_cliente'            => $dir->id_usuario,
                'id_comercio'           => $suc->id_comercio,
                'id_sucursal'           => $suc->id_sucursal,
                'id_direccion'          => $dir->id_direccion,
                'id_estado'             => $estados[$estado],
                'latitud_entrega'       => $dir->latitud_envio,
                'longitud_entrega'      => $dir->longitud_envio,
                'direccion_entrega'     => $dir->detalle_calle . ', ' . $dir->referencia,
                'instrucciones_entrega' => null,
                'distancia_km'          => rand(20, 80) / 10,
                'subtotal'              => 0, 
                'tarifa_envio'          => 40,
                'pago_repartidor'       => 30,
                'descuento'             => 0,
                'base_gravada'          => 0, 
                'isv'                   => 0, 
                'propina'               => $cancelado ? 0 : 10,
                'total'                 => 0, 
                'eta_minutos'           => 30,
                'motivo_cancelacion'    => $cancelado ? 'El cliente canceló el pedido' : null,
                'fecha_creacion'        => $creacion,
                'fecha_entrega'         => $entregado ? $creacion->copy()->addMinutes(30) : null,
                'created_at'            => $now,
                'updated_at'            => $now,
            ];
        }

        DB::table('pedidos')->insert($filas);
    }
}