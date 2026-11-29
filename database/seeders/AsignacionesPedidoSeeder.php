<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AsignacionesPedidoSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        
        $idAdmin = DB::table('usuarios')->where('rol', 'admin')->orderBy('id_usuario')->value('id_usuario');

        
        $repartidores = DB::table('repartidores')
            ->join('zonas', 'zonas.id_zona', '=', 'repartidores.id_zona')
            ->where('repartidores.estado_aprobacion', 'aprobado')
            ->get(['repartidores.id_repartidor', 'zonas.id_ciudad']);

        
        $estadoAsignacion = [
            'Entregado'      => 'completada',
            'En camino'      => 'aceptada',
            'En preparación' => 'asignada',
        ];

        
        $pedidos = DB::table('pedidos')
            ->join('estados_pedido', 'estados_pedido.id_estado', '=', 'pedidos.id_estado')
            ->join('sucursales', 'sucursales.id_sucursal', '=', 'pedidos.id_sucursal')
            ->join('zonas', 'zonas.id_zona', '=', 'sucursales.id_zona')
            ->whereIn('estados_pedido.nombre', array_keys($estadoAsignacion))
            ->orderBy('pedidos.id_pedido')
            ->get(['pedidos.id_pedido', 'pedidos.fecha_creacion', 'estados_pedido.nombre as estado', 'zonas.id_ciudad']);

        $filas = [];
        $entregados = 0;

        foreach ($pedidos as $p) {
            
            $locales = $repartidores->where('id_ciudad', $p->id_ciudad);
            $repartidor = ($locales->isEmpty() ? $repartidores : $locales)->random();

            $creacion = Carbon::parse($p->fecha_creacion);
            $estado = $estadoAsignacion[$p->estado];

            
            if ($p->estado === 'Entregado' && $entregados < 4) {
                $otro = $repartidores->where('id_repartidor', '!=', $repartidor->id_repartidor)->random();
                $filas[] = $this->fila(
                    $p->id_pedido, $otro->id_repartidor, $idAdmin, 'rechazada',
                    $creacion->copy()->addMinutes(10), $creacion->copy()->addMinutes(12),
                    'No puedo tomar el pedido en este momento', $now
                );
            }
            if ($p->estado === 'Entregado') {
                $entregados++;
            }

            
            $filas[] = $this->fila(
                $p->id_pedido, $repartidor->id_repartidor, $idAdmin, $estado,
                $creacion->copy()->addMinutes(15),
                $estado === 'asignada' ? null : $creacion->copy()->addMinutes(17),
                null, $now
            );
        }

        DB::table('asignaciones_pedido')->insert($filas);

        
        DB::table('repartidores')
            ->whereIn('id_repartidor', DB::table('asignaciones_pedido')->whereIn('estado', ['asignada', 'aceptada'])->pluck('id_repartidor'))
            ->update(['estado' => 'ocupado']);

        
        foreach (DB::table('metas_repartidor')->get() as $m) {
            $entregas = DB::table('asignaciones_pedido')
                ->join('pedidos', 'pedidos.id_pedido', '=', 'asignaciones_pedido.id_pedido')
                ->where('asignaciones_pedido.id_repartidor', $m->id_repartidor)
                ->where('asignaciones_pedido.estado', 'completada')
                ->whereBetween('pedidos.fecha_entrega', [$m->fecha_inicio, $m->fecha_fin])
                ->count();

            DB::table('metas_repartidor')->where('id_meta', $m->id_meta)->update(['entregas_realizadas' => $entregas]);
        }
    }

    private function fila($idPedido, $idRepartidor, $idAdmin, $estado, $asignada, $respuesta, $motivo, $now): array
    {
        return [
            'id_pedido'         => $idPedido,
            'id_repartidor'     => $idRepartidor,
            'id_usuario_asigna' => $idAdmin,
            'estado'            => $estado,
            'fecha_asignacion'  => $asignada->min($now),
            'fecha_respuesta'   => $respuesta ? $respuesta->min($now) : null,
            'motivo_rechazo'    => $motivo,
            'created_at'        => $now,
            'updated_at'        => $now,
        ];
    }
}