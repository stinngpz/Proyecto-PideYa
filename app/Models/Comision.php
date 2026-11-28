<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Comision extends Model
{
    protected $table = 'comisiones';
    protected $primaryKey = 'id_comision';

    protected $fillable = [
        'id_pedido',
        'porcentaje',
        'base_comision',
        'monto_comision',
    ];

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    // Registra la comisión de PideYa sobre la venta del comercio (sin envío, ISV ni propina).
    // Si ya existe, la devuelve tal cual: un pedido tiene una sola comisión.
    public static function registrar(Pedido $pedido): self
    {
        $pedido->loadMissing('comercio');
        $base = round((float) $pedido->subtotal - (float) $pedido->descuento, 2);
        $porcentaje = (float) $pedido->comercio->porcentaje_comision;

        return self::firstOrCreate(
            ['id_pedido' => $pedido->id_pedido],
            [
                'porcentaje'     => $porcentaje,
                'base_comision'  => $base,
                'monto_comision' => round($base * $porcentaje / 100, 2),
            ]
        );
    }
}
