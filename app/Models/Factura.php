<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Factura extends Model
{
    use HasFactory;

    protected $table = 'facturas';
    protected $primaryKey = 'id_factura';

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
            'importe_comida' => 'decimal:2',
            'importe_envio' => 'decimal:2',
            'descuento' => 'decimal:2',
            'importe_gravado_15' => 'decimal:2',
            'importe_exento' => 'decimal:2',
            'importe_exonerado' => 'decimal:2',
            'isv_15' => 'decimal:2',
            'propina' => 'decimal:2',
            'total' => 'decimal:2',
            'es_vigente' => 'boolean',
            'fecha_emision' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones ---

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function cai()
    {
        return $this->belongsTo(Cai::class, 'id_cai', 'id_cai');
    }
}