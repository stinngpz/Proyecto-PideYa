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
            ->get(['id_oferta', 'id_comercio', 'codigo_cupon']);

        $filas = [];

        foreach ($ofertas as $i => $o) {
            // Los cupones de comercio valen en todo su menú; las ofertas, en 1 o 2 productos
            $productos = DB::table('comercio_productos')
                ->where('id_comercio', $o->id_comercio)
                ->orderBy('id_comercio_producto')
                ->when(!$o->codigo_cupon, fn ($q) => $q->limit($i < 10 ? 2 : 1))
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