<?php

namespace Tests\Unit;

use App\Models\Cupon;
use App\Models\Oferta;
use PHPUnit\Framework\TestCase;

class DescuentosTest extends TestCase
{
    public function test_el_cupon_no_aplica_si_no_llega_al_minimo(): void
    {
        $cupon = new Cupon(['tipo_descuento' => 'monto', 'valor' => 50, 'monto_minimo' => 200]);

        $this->assertSame(0.0, $cupon->montoPara(150));
        $this->assertSame(50.0, $cupon->montoPara(250));
    }

    public function test_el_cupon_de_monto_no_pasa_del_total(): void
    {
        $cupon = new Cupon(['tipo_descuento' => 'monto', 'valor' => 100, 'monto_minimo' => 0]);

        $this->assertSame(60.0, $cupon->montoPara(60));
    }

    public function test_el_cupon_de_porcentaje(): void
    {
        $cupon = new Cupon(['tipo_descuento' => 'porcentaje', 'valor' => 10, 'monto_minimo' => 0]);

        $this->assertSame(25.5, $cupon->montoPara(255));
        $this->assertSame('10% OFF', $cupon->etiqueta());
    }

    public function test_la_oferta_de_la_plataforma_cubre_todo_el_pedido(): void
    {
        $oferta = new Oferta(['tipo_descuento' => 'porcentaje', 'descuento' => 15, 'monto_minimo' => 100]);
        $oferta->id_comercio = null;

        $this->assertSame(30.0, $oferta->montoPara([], 200));
        $this->assertSame(0.0, $oferta->montoPara([], 90));
        $this->assertSame('15% OFF', $oferta->etiqueta());
    }
}
