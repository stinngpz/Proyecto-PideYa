<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class CuponSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $cupones = [];

        // Bucle para generar 25 registros de cupones
        for($i = 1; $i <= 25; $i++){
            $cupones[] = [
                'codigo' => 'CUPON'. $i .'2026',
                'descripcion' => 'Cupon de descuento numero ' . $i,
                'tipo_descuento' => ($i % 2 == 0) ? 'porcentaje': 'monto',
                'valor' => ($i % 2 == 0)? 10.00 : 50.00,
                'monto_minimo'=>100.00,
                //Promocion de ejemplo: primeros 100 personas que lo usen
                'limite_usos' => 100,
                'usos_actuales' => 0,
                'fecha_inicio' => Carbon::now()->subDays(5),
                'fecha_fin'=> Carbon::now()->addDays(30),
                'activo'=> true,   
                'created_at' =>Carbon::now(),
                'updated_at'=>Carbon::now(),
            ];
        }
        DB::table('cupones')->insert($cupones);
    }
}
