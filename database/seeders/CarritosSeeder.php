<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CarritosSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $clientes = DB::table('usuarios')
            ->where('rol', 'cliente')
            ->orderBy('id_usuario')
            ->limit(20)
            ->pluck('id_usuario');

    
        $comercios = DB::table('comercios')
            ->where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', 1)
            ->orderBy('id_comercio')
            ->pluck('id_comercio');

        $filas = [];

        foreach ($clientes as $i => $idCliente) {
            $filas[] = [
                'id_cliente'  => $idCliente,
                'id_comercio' => $comercios[$i % $comercios->count()],
                'expira_en'   => $now->copy()->addDay(),
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }

        DB::table('carritos')->insert($filas);
    }
}