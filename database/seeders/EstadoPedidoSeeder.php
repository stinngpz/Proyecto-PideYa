<?php

namespace Database\Seeders;

use App\Helpers\FlujoPedido;
use App\Models\EstadoPedido;
use Illuminate\Database\Seeder;

class EstadoPedidoSeeder extends Seeder
{
    public function run(): void
    {
        // El orden importa: "Pendiente" debe ser el 1 porque es el estado por defecto de pedidos
        foreach (array_keys(FlujoPedido::ESTADOS) as $indice => $nombre) {
            EstadoPedido::firstOrCreate(['nombre' => $nombre], ['orden' => $indice + 1]);
        }
    }
}
