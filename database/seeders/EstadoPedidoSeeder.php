<?php

namespace Database\Seeders;

use App\Helpers\FlujoPedido;
use App\Models\EstadoPedido;
use Illuminate\Database\Seeder;

class EstadoPedidoSeeder extends Seeder
{
    public function run(): void
    {
        // Recibido (el primero) tiene que quedar con id 1
        foreach (array_keys(FlujoPedido::ESTADOS) as $indice => $nombre) {
            EstadoPedido::firstOrCreate(['nombre' => $nombre], ['orden' => $indice + 1]);
        }
    }
}
