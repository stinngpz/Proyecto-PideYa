<?php

namespace Tests\Unit;

use App\Helpers\FlujoPedido;
use PHPUnit\Framework\TestCase;

class FlujoPedidoTest extends TestCase
{
    public function test_los_estados_siguen_el_orden_de_la_rubrica(): void
    {
        $this->assertSame(
            ['Recibido', 'En Cocina', 'Asignado a Repartidor', 'En Ruta', 'Entregado', 'Cancelado'],
            array_keys(FlujoPedido::ESTADOS)
        );
    }

    public function test_el_comercio_solo_acepta_o_rechaza(): void
    {
        $this->assertSame(['En Cocina', 'Cancelado'], FlujoPedido::siguientes('Recibido'));
        $this->assertSame(['Cancelado'], FlujoPedido::siguientes('En Cocina'));
    }

    public function test_un_pedido_entregado_no_se_puede_mover(): void
    {
        $this->assertSame([], FlujoPedido::siguientes('Entregado'));
        $this->assertSame([], FlujoPedido::siguientes('Cancelado'));
    }
}
