<?php

namespace Database\Seeders;

use App\Models\Comision;
use App\Models\EstadoPedido;
use App\Models\Factura;
use App\Models\Pago;
use App\Models\Pedido;
use Illuminate\Database\Seeder;

// Va al final porque las opciones y descuentos cambian los totales
class FacturacionSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Pedido::all() as $pedido) {
            Pago::where('id_pedido', $pedido->id_pedido)->update(['monto' => $pedido->total]);
        }

        $entregados = Pedido::where('id_estado', EstadoPedido::where('nombre', 'Entregado')->value('id_estado'))
            ->orderBy('fecha_entrega')
            ->get();

        foreach ($entregados as $pedido) {
            Comision::registrar($pedido);
            $factura = Factura::emitir($pedido);
            $factura->update(['fecha_emision' => $pedido->fecha_entrega]);
        }
    }
}
