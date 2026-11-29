<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class OfertaProductosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $ofertas = DB::table('ofertas')
            ->whereNotNull('id_comercio')
            ->orderBy('id_oferta')
            ->get(['id_oferta', 'id_comercio']);

        $filas = [];

        foreach ($ofertas as $i => $o) {
            $cantidad = $i < 10 ? 2 : 1;

            $productos = DB::table('comercio_productos')
                ->where('id_comercio', $o->id_comercio)
                ->orderBy('id_comercio_producto')
                ->limit($cantidad)
                ->pluck('id_comercio_producto');

            foreach ($productos as $idComercioProducto) {
                $filas[] = [
                    'id_oferta'            => $o->id_oferta,
                    'id_comercio_producto' => $idComercioProducto,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ];
            }
        }

        DB::table('oferta_productos')->insert($filas);
    }
}