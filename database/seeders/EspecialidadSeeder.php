<?php

namespace Database\Seeders;

use App\Models\Especialidad;
use Illuminate\Database\Seeder;

class EspecialidadSeeder extends Seeder
{
    public function run(): void
    {
        $especialidades = [
            'Alitas', 'Café', 'Carnes', 'Comida china', 'Comida típica', 'Desayunos',
            'Hamburguesas', 'Heladería', 'Internacional', 'Mariscos', 'Pizza', 'Pollo asado',
            'Pollo frito', 'Postres', 'Saludable', 'Sándwiches', 'Sushi', 'Tacos', 'Panadería', 'Otras',
        ];

        foreach ($especialidades as $nombre) {
            Especialidad::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
