<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Pasa los estados viejos a los de la rúbrica sin perder pedidos:
// Pendiente -> Recibido, Aceptado y En preparación -> En Cocina, Listo para recoger -> Asignado a Repartidor
// (o En Cocina si todavía nadie lo aceptó), En camino -> En Ruta.
// En una base nueva (migrate:fresh) no hace nada: el seeder ya crea los nombres nuevos.
return new class extends Migration
{
    public function up(): void
    {
        $id = DB::table('estados_pedido')->pluck('id_estado', 'nombre');

        if (!isset($id['Pendiente'])) {
            return;
        }

        DB::transaction(function () use ($id) {
            // "orden" es UNIQUE: primero se apartan los números para poder reacomodarlos
            DB::table('estados_pedido')->update(['orden' => DB::raw('orden + 100')]);

            // Lo que estaba "Listo para recoger" sin repartidor aceptado vuelve a cocina
            DB::table('pedidos')
                ->where('id_estado', $id['Listo para recoger'])
                ->whereNotExists(fn ($q) => $q->from('asignaciones_pedido')
                    ->whereColumn('asignaciones_pedido.id_pedido', 'pedidos.id_pedido')
                    ->whereIn('asignaciones_pedido.estado', ['aceptada', 'completada']))
                ->update(['id_estado' => $id['Aceptado']]);

            // "En preparación" se une a "En Cocina" (pedidos e historial) y se elimina
            DB::table('pedidos')->where('id_estado', $id['En preparación'])->update(['id_estado' => $id['Aceptado']]);
            DB::table('historial_estado')->where('nuevo_estado', $id['En preparación'])->update(['nuevo_estado' => $id['Aceptado']]);
            DB::table('historial_estado')->where('estado_anterior', $id['En preparación'])->update(['estado_anterior' => $id['Aceptado']]);
            DB::table('estados_pedido')->where('id_estado', $id['En preparación'])->delete();

            // Lo que ya tiene un repartidor que aceptó pasa a "Asignado a Repartidor"
            DB::table('pedidos')
                ->where('id_estado', $id['Aceptado'])
                ->whereExists(fn ($q) => $q->from('asignaciones_pedido')
                    ->whereColumn('asignaciones_pedido.id_pedido', 'pedidos.id_pedido')
                    ->where('asignaciones_pedido.estado', 'aceptada'))
                ->update(['id_estado' => $id['Listo para recoger']]);

            $nuevos = [
                'Pendiente'          => ['Recibido', 1],
                'Aceptado'           => ['En Cocina', 2],
                'Listo para recoger' => ['Asignado a Repartidor', 3],
                'En camino'          => ['En Ruta', 4],
                'Entregado'          => ['Entregado', 5],
                'Cancelado'          => ['Cancelado', 6],
            ];

            foreach ($nuevos as $viejo => [$nombre, $orden]) {
                DB::table('estados_pedido')->where('id_estado', $id[$viejo])->update(['nombre' => $nombre, 'orden' => $orden]);
            }
        });
    }

    public function down(): void
    {
        $id = DB::table('estados_pedido')->pluck('id_estado', 'nombre');

        if (!isset($id['Recibido'])) {
            return;
        }

        DB::transaction(function () use ($id) {
            DB::table('estados_pedido')->update(['orden' => DB::raw('orden + 100')]);

            $viejos = [
                'Recibido'              => ['Pendiente', 1],
                'En Cocina'             => ['Aceptado', 2],
                'Asignado a Repartidor' => ['Listo para recoger', 4],
                'En Ruta'               => ['En camino', 5],
                'Entregado'             => ['Entregado', 6],
                'Cancelado'             => ['Cancelado', 7],
            ];

            foreach ($viejos as $nuevo => [$nombre, $orden]) {
                DB::table('estados_pedido')->where('id_estado', $id[$nuevo])->update(['nombre' => $nombre, 'orden' => $orden]);
            }

            DB::table('estados_pedido')->insert(['nombre' => 'En preparación', 'orden' => 3, 'created_at' => now(), 'updated_at' => now()]);
        });
    }
};
