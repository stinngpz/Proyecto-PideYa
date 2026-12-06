<?php

namespace Tests\Unit;

use App\Helpers\FlujoPedido;
use App\Models\EstadoPedido;
use App\Models\Pedido;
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
        $this->assertSame([], FlujoPedido::siguientes('En Cocina'));
    }

    public function test_el_comercio_avisa_listo_solo_despues_de_aceptar(): void
    {
        $pedido = fn (string $estado, $listo = null) => (new Pedido)
            ->setRawAttributes(['fecha_listo' => $listo])
            ->setRelation('estado', new EstadoPedido(['nombre' => $estado]));

        $this->assertFalse(FlujoPedido::puedeMarcarListo($pedido('Recibido')));
        $this->assertTrue(FlujoPedido::puedeMarcarListo($pedido('En Cocina')));
        $this->assertTrue(FlujoPedido::puedeMarcarListo($pedido('Asignado a Repartidor')));
        $this->assertFalse(FlujoPedido::puedeMarcarListo($pedido('En Cocina', now())));
        $this->assertFalse(FlujoPedido::puedeMarcarListo($pedido('En Ruta')));
    }

    public function test_un_pedido_entregado_no_se_puede_mover(): void
    {
        $this->assertSame([], FlujoPedido::siguientes('Entregado'));
        $this->assertSame([], FlujoPedido::siguientes('Cancelado'));
    }
}
