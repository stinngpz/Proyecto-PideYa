<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PersonalizacionSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $productos = DB::table('comercio_productos')
            ->join('productos', 'productos.id_producto', '=', 'comercio_productos.id_producto')
            ->where(fn ($q) => $q->where('productos.nombre', 'like', 'Hamburguesa de res%')
                ->orWhere('productos.nombre', 'like', 'Hamburguesa doble%')
                ->orWhere('productos.nombre', 'like', 'Parrillada%'))
            ->get(['comercio_productos.id_comercio_producto', 'productos.nombre']);

        foreach ($productos as $p) {
            $this->grupo($p->id_comercio_producto, 'Término de cocción', 'unica', true, 1, [
                ['Término medio', 0], ['Tres cuartos', 0], ['Bien cocido', 0],
            ], $now);

            if (str_starts_with($p->nombre, 'Hamburguesa')) {
                $this->grupo($p->id_comercio_producto, 'Ingredientes extra', 'multiple', false, 4, [
                    ['Queso extra', 15], ['Tocino', 20], ['Aguacate', 25], ['Huevo frito', 15], ['Jalapeños', 10],
                ], $now);
            }
        }
    }

    private function grupo(int $idComercioProducto, string $nombre, string $tipo, bool $obligatorio, int $max, array $opciones, $now): void
    {
        $existe = DB::table('grupos_opciones')
            ->where('id_comercio_producto', $idComercioProducto)
            ->where('nombre', $nombre)
            ->exists();

        if ($existe) {
            return;
        }

        $idGrupo = DB::table('grupos_opciones')->insertGetId([
            'id_comercio_producto' => $idComercioProducto,
            'nombre'               => $nombre,
            'tipo'                 => $tipo,
            'obligatorio'          => $obligatorio ? 1 : 0,
            'max_opciones'         => $max,
            'created_at'           => $now,
            'updated_at'           => $now,
        ]);

        DB::table('opciones_producto')->insert(array_map(fn ($o) => [
            'id_grupo'         => $idGrupo,
            'nombre'           => $o[0],
            'precio_adicional' => $o[1],
            'esta_disponible'  => 1,
            'created_at'       => $now,
            'updated_at'       => $now,
        ], $opciones));
    }
}
