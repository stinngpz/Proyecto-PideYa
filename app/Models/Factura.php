<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class Factura extends Model
{
    protected $table = 'facturas';
    protected $primaryKey = 'id_factura';

    // es_vigente no va aquí: MySQL la calcula sola a partir del estado
    protected $fillable = [
        'id_pedido',
        'id_cai',
        'numero_cai',
        'correlativo',
        'rtn_cliente',
        'nombre_cliente',
        'rtn_comercio',
        'importe_comida',
        'importe_envio',
        'descuento',
        'importe_gravado_15',
        'importe_exento',
        'importe_exonerado',
        'isv_15',
        'propina',
        'total',
        'estado',
        'fecha_emision',
    ];

    protected function casts(): array
    {
        return [
            'importe_comida'     => 'decimal:2',
            'importe_envio'      => 'decimal:2',
            'descuento'          => 'decimal:2',
            'importe_gravado_15' => 'decimal:2',
            'importe_exento'     => 'decimal:2',
            'importe_exonerado'  => 'decimal:2',
            'isv_15'             => 'decimal:2',
            'propina'            => 'decimal:2',
            'total'              => 'decimal:2',
            'fecha_emision'      => 'datetime',
        ];
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function cai()
    {
        return $this->belongsTo(Cai::class, 'id_cai', 'id_cai');
    }

    // El correlativo se guarda sin guiones (16 dígitos); así se muestra con guiones
    public function numeroFormateado(): string
    {
        $c = $this->correlativo;

        return substr($c, 0, 3) . '-' . substr($c, 3, 3) . '-' . substr($c, 6, 2) . '-' . substr($c, 8);
    }

    // Emite la factura de un pedido con el CAI vigente de su comercio.
    // Lanza RuntimeException si no se puede (ya facturado o sin CAI disponible).
    public static function emitir(Pedido $pedido): self
    {
        // Se lee de nuevo de la base para tener los montos guardados, no los que haya en memoria
        $pedido = $pedido->fresh(['cliente', 'comercio']);

        return DB::transaction(function () use ($pedido) {
            $yaTiene = self::where('id_pedido', $pedido->id_pedido)->where('estado', 'emitida')->exists();
            if ($yaTiene) {
                throw new RuntimeException('Este pedido ya tiene una factura emitida.');
            }

            // lockForUpdate: si dos facturas se emiten al mismo tiempo,
            // la segunda espera y no se repite el número
            $cai = Cai::where('id_comercio', $pedido->id_comercio)
                ->where('activo', true)
                ->whereDate('fecha_limite_emision', '>=', now())
                ->whereColumn('correlativo_actual', '<', 'rango_final')
                ->orderBy('fecha_limite_emision')
                ->lockForUpdate()
                ->first();

            if (!$cai || !$cai->disponible()) {
                throw new RuntimeException('El comercio no tiene un CAI vigente con números disponibles.');
            }

            $numero = $cai->siguienteNumero();
            $cai->update(['correlativo_actual' => $numero]);

            $cliente = $pedido->cliente;

            return self::create([
                'id_pedido'          => $pedido->id_pedido,
                'id_cai'             => $cai->id_cai,
                'numero_cai'         => $cai->numero_cai,
                'correlativo'        => str_replace('-', '', $cai->formatear($numero)),
                'rtn_cliente'        => $cliente?->rtn_para_sar,
                // Sin RTN la factura sale a "Consumidor Final"
                'nombre_cliente'     => $cliente?->rtn_para_sar
                    ? trim($cliente->nombre . ' ' . $cliente->apellido)
                    : 'Consumidor Final',
                'rtn_comercio'       => $pedido->comercio->rtn,
                'importe_comida'     => $pedido->subtotal,
                'importe_envio'      => $pedido->tarifa_envio,
                'descuento'          => $pedido->descuento ?? 0,
                // Los precios de comida ya traen el ISV; el envío no lleva ISV y va como exento
                'importe_exento'     => $pedido->tarifa_envio,
                'importe_gravado_15' => $pedido->base_gravada,
                'isv_15'             => $pedido->isv,
                'propina'            => $pedido->propina ?? 0,
                'total'              => $pedido->total,
                'fecha_emision'      => now(),
            ]);
        });
    }
}
