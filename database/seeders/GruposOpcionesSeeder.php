<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GruposOpcionesSeeder extends Seeder
{
    // Productos que llevan "Tamaño" (el refresco usa sus propias medidas en OpcionesProductoSeeder)
    private const CON_TAMANO = ['Refresco', 'Latte', 'Capuchino', 'Mocha', 'Smoothie', 'Papas fritas', 'Pizza'];

    // Productos que llevan "Extras" (queso, tocino, salsa)
    private const CON_EXTRAS = ['Baleada', 'Hamburguesa de pollo', 'Chicken', 'Alitas', 'Plato típico', 'Sandwich'];

    // Estos reciben sus grupos en PersonalizacionSeeder
    private const PERSONALIZADOS = ['Hamburguesa de res', 'Hamburguesa doble', 'Parrillada'];

    public function run(): void
    {
        $now = now();

        // Solo productos de restaurantes
        $productos = DB::table('comercio_productos')
            ->join('productos', 'productos.id_producto', '=', 'comercio_productos.id_producto')
            ->join('comercios', 'comercios.id_comercio', '=', 'comercio_productos.id_comercio')
            ->join('tipos_comercio', 'tipos_comercio.id_tipo_comercio', '=', 'comercios.id_tipo_comercio')
            ->where('tipos_comercio.grupo', 'restaurante')
            ->orderBy('comercio_productos.id_comercio_producto')
            ->get(['comercio_productos.id_comercio', 'comercio_productos.id_comercio_producto', 'productos.nombre']);

        $filas = [];

        // Un grupo por restaurante, en el primer producto al que le tenga sentido
        foreach ($productos->groupBy('id_comercio') as $delComercio) {
            foreach ($delComercio as $p) {
                if ($this->empieza($p->nombre, self::PERSONALIZADOS)) {
                    continue;
                }

                if ($this->empieza($p->nombre, self::CON_TAMANO)) {
                    $filas[] = $this->grupo($p->id_comercio_producto, 'Tamaño', 'unica', 1, 1, $now);
                    break;
                }

                if ($this->empieza($p->nombre, self::CON_EXTRAS)) {
                    $filas[] = $this->grupo($p->id_comercio_producto, 'Extras', 'multiple', 0, 3, $now);
                    break;
                }
            }
        }

        // Todo refresco se vende en 3 tamaños, aunque su comercio ya tenga otro grupo
        $conGrupo = array_column($filas, 'id_comercio_producto');
        $refrescos = DB::table('comercio_productos')
            ->join('productos', 'productos.id_producto', '=', 'comercio_productos.id_producto')
            ->where('productos.nombre', 'Refresco')
            ->whereNotIn('comercio_productos.id_comercio_producto', $conGrupo)
            ->pluck('comercio_productos.id_comercio_producto');

        foreach ($refrescos as $idComercioProducto) {
            $filas[] = $this->grupo($idComercioProducto, 'Tamaño', 'unica', 1, 1, $now);
        }

        DB::table('grupos_opciones')->insert($filas);
    }

    private function empieza(string $nombre, array $prefijos): bool
    {
        foreach ($prefijos as $prefijo) {
            if (str_starts_with($nombre, $prefijo)) {
                return true;
            }
        }

        return false;
    }

    private function grupo(int $idComercioProducto, string $nombre, string $tipo, int $obligatorio, int $max, $now): array
    {
        return [
            'id_comercio_producto' => $idComercioProducto,
            'nombre'               => $nombre,
            'tipo'                 => $tipo,
            'obligatorio'          => $obligatorio,
            'max_opciones'         => $max,
            'created_at'           => $now,
            'updated_at'           => $now,
        ];
    }
}
