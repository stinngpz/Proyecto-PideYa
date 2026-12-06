<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OfertasSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $comercios = DB::table('comercios')
            ->where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', 1)
            ->get(['id_comercio', 'nombre']);

        $filas = [];

        // Cada comercio tiene una promoción, pero solo 1 de cada 3 está vigente:
        // las demás ya vencieron o el comercio las pausó (sirven de historial para pedidos viejos)
        foreach ($comercios as $i => $c) {
            $filas[] = match ($i % 3) {
                0 => $this->fila($c->id_comercio, '15% de descuento en ' . $c->nombre, null, 'porcentaje', 15, 150, $now),
                1 => $this->fila($c->id_comercio, 'L 30 de descuento en ' . $c->nombre, null, 'monto', 30, 150, $now, -30, -4),
                2 => $this->fila($c->id_comercio, '10% de descuento en ' . $c->nombre, null, 'porcentaje', 10, 200, $now, -30, 30, false),
            };
        }

        // Cupones propios de 5 comercios que no tienen oferta vigente: el cliente escribe el código en el checkout
        $cupones = [['porcentaje', 20, 150], ['monto', 40, 250], ['porcentaje', 25, 300], ['monto', 25, 120], ['porcentaje', 15, 180]];
        $sinOferta = $comercios->filter(fn ($c, $i) => $i % 3 !== 0)->take(count($cupones))->values();
        foreach ($sinOferta as $i => $c) {
            [$tipo, $valor, $minimo] = $cupones[$i];
            $codigo = Str::of($c->nombre)->ascii()->upper()->replaceMatches('/[^A-Z]/', '')->substr(0, 8) . $valor;
            $nombre = ($tipo === 'porcentaje' ? $valor . '%' : 'L ' . $valor) . ' con cupón en ' . $c->nombre;
            $filas[] = $this->fila($c->id_comercio, $nombre, (string) $codigo, $tipo, $valor, $minimo, $now);
        }

        // Ofertas generales de la plataforma con cupón
        $filas[] = $this->fila(null, 'Bienvenida PideYa', 'BIENVENIDA', 'porcentaje', 10, 200, $now);
        $filas[] = $this->fila(null, 'Ahorra L 50', 'AHORRA50', 'monto', 50, 300, $now);

        // Más ofertas generales de la plataforma (cada pedido aplica como máximo una)
        $filas[] = $this->fila(null, 'Fin de semana 15%', 'FINDE15', 'porcentaje', 15, 250, $now);
        $filas[] = $this->fila(null, 'PideYa L 20', 'PIDEYA20', 'monto', 20, 120, $now);
        $filas[] = $this->fila(null, 'Noche 10%', 'NOCHE10', 'porcentaje', 10, 180, $now);
        $filas[] = $this->fila(null, 'Ahorra L 100', 'AHORRA100', 'monto', 100, 600, $now);
        $filas[] = $this->fila(null, 'Combo 12%', 'COMBO12', 'porcentaje', 12, 350, $now);

        DB::table('ofertas')->insert($filas);
    }

    // $desde y $hasta son días respecto a hoy (negativo = en el pasado)
    private function fila($idComercio, $nombre, $cupon, $tipo, $descuento, $minimo, $now, $desde = -30, $hasta = 30, $activa = true): array
    {
        return [
            'id_comercio'    => $idComercio,
            'nombre'         => $nombre,
            'descripcion'    => 'Promoción por tiempo limitado.',
            'codigo_cupon'   => $cupon,
            'tipo_descuento' => $tipo,
            'descuento'      => $descuento,
            'fecha_inicio'   => $now->copy()->addDays($desde),
            'fecha_fin'      => $now->copy()->addDays($hasta),
            'condiciones'    => 'Válido en pedidos de L ' . $minimo . ' o más.',
            'monto_minimo'   => $minimo,
            'activa'         => $activa ? 1 : 0,
            'created_at'     => $now,
            'updated_at'     => $now,
        ];
    }
}