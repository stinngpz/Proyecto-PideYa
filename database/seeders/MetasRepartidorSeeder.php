<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MetasRepartidorSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Meta semanal
        $inicio = $now->copy()->startOfWeek();
        $fin    = $now->copy()->endOfWeek();

        //Valores de la meta
        $metas = [20, 30, 40];

        $repartidores = DB::table('repartidores')->orderBy('id_repartidor')->pluck('id_repartidor');

        // Entregas completadas en la semana de la meta
        $entregas = DB::table('asignaciones_pedido')
            ->where('estado', 'completada')
            ->whereBetween('fecha_asignacion', [$inicio, $fin])
            ->selectRaw('id_repartidor, count(*) as total')
            ->groupBy('id_repartidor')
            ->pluck('total', 'id_repartidor');

        $filas = [];

        foreach ($repartidores as $i => $idRepartidor) {
            $meta = $metas[$i % 3];

            $filas[] = [
                'id_repartidor'       => $idRepartidor,
                'fecha_inicio'        => $inicio,
                'fecha_fin'           => $fin,
                'meta_entregas'       => $meta,
                'entregas_realizadas' => (int) ($entregas[$idRepartidor] ?? 0),
                'bono'                => $meta * 10, // 10 lempiras por entrega de la meta
                'created_at'          => $now,
                'updated_at'          => $now,
            ];
        }

        DB::table('metas_repartidor')->insert($filas);
    }
}