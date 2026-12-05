<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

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

        // Una oferta por comercio pero sin cupon 
        foreach ($comercios as $i => $c) {
            if ($i % 2 === 0) {
                $filas[] = $this->fila($c->id_comercio, '15% de descuento en ' . $c->nombre, null, 'porcentaje', 15, 150, $now);
            } else {
                $filas[] = $this->fila($c->id_comercio, 'L 30 de descuento en ' . $c->nombre, null, 'monto', 30, 150, $now);
            }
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

    private function fila($idComercio, $nombre, $cupon, $tipo, $descuento, $minimo, $now): array
    {
        return [
            'id_comercio'    => $idComercio,
            'nombre'         => $nombre,
            'descripcion'    => 'Promoción por tiempo limitado.',
            'codigo_cupon'   => $cupon,
            'tipo_descuento' => $tipo,
            'descuento'      => $descuento,
            'fecha_inicio'   => $now->copy()->subDays(30),
            'fecha_fin'      => $now->copy()->addDays(30),
            'condiciones'    => 'Válido en pedidos de L ' . $minimo . ' o más.',
            'monto_minimo'   => $minimo,
            'activa'         => 1,
            'created_at'     => $now,
            'updated_at'     => $now,
        ];
    }
}