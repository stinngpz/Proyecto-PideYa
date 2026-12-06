<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Reglas de negocio que la base de datos revisa sola (CHECK). Los montos que salen de cálculos
// aceptan 5 centavos de diferencia por el redondeo a 2 decimales.
return new class extends Migration
{
    private const RESTRICCIONES = [
        'comercios' => [
            'chk_comercios_comision' => 'porcentaje_comision BETWEEN 0 AND 100',
        ],
        'comisiones' => [
            'chk_comisiones_calculo' => 'porcentaje BETWEEN 0 AND 100 AND base_comision >= 0 AND monto_comision >= 0 AND monto_comision <= base_comision',
        ],
        'detalle_pedido' => [
            'chk_detalle_pedido_valores' => 'cantidad > 0 AND precio_normal >= 0 AND subtotal_linea >= 0 AND (precio_oferta IS NULL OR precio_oferta BETWEEN 0 AND precio_normal)',
        ],
        'facturas' => [
            'chk_facturas_total_cuadra' => 'ABS(total - (importe_gravado_15 + isv_15 + importe_exento + importe_exonerado + propina)) <= 0.05',
            'chk_facturas_isv_15'       => 'ABS(isv_15 - importe_gravado_15 * 0.15) <= 0.05',
        ],
        'grupos_opciones' => [
            'chk_grupos_opciones_unica' => "(max_opciones IS NULL OR max_opciones >= 1) AND (tipo = 'multiple' OR max_opciones IS NULL OR max_opciones = 1)",
        ],
        'metas_repartidor' => [
            'chk_metas_valores' => 'fecha_fin > fecha_inicio AND meta_entregas > 0 AND entregas_realizadas >= 0 AND bono >= 0',
        ],
        'oferta_aplicada' => [
            'chk_oferta_aplicada_monto' => 'monto_descuento >= 0',
        ],
        'ofertas' => [
            'chk_ofertas_valores' => "descuento > 0 AND (tipo_descuento = 'monto' OR descuento <= 100) AND fecha_fin > fecha_inicio AND monto_minimo >= 0",
        ],
        'pedidos' => [
            'chk_pedidos_montos_no_negativos' => 'distancia_km >= 0 AND subtotal >= 0 AND tarifa_envio >= 0 AND pago_repartidor >= 0 AND descuento >= 0 AND descuento_tercera_edad >= 0 AND base_gravada >= 0 AND isv >= 0 AND propina >= 0 AND total >= 0',
            'chk_pedidos_descuento_max'       => 'descuento + descuento_tercera_edad <= subtotal + 0.01',
            'chk_pedidos_total_cuadra'        => 'ABS(total - (base_gravada + isv + tarifa_envio + propina)) <= 0.05',
        ],
    ];

    public function up(): void
    {
        // SQLite (pruebas en memoria) no permite agregar CHECK a una tabla que ya existe
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (self::RESTRICCIONES as $tabla => $reglas) {
            foreach ($reglas as $nombre => $condicion) {
                DB::statement("ALTER TABLE {$tabla} ADD CONSTRAINT {$nombre} CHECK ({$condicion})");
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            return;
        }

        foreach (self::RESTRICCIONES as $tabla => $reglas) {
            foreach (array_keys($reglas) as $nombre) {
                DB::statement("ALTER TABLE {$tabla} DROP CONSTRAINT {$nombre}");
            }
        }
    }
};
