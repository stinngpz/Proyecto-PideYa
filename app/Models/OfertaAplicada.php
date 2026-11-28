<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfertaAplicada extends Model
{
    use HasFactory;

    protected $table = 'oferta_aplicada';
    protected $primaryKey = 'id_oferta_aplicada';

    protected $fillable = [
        'id_oferta',
        'id_pedido',
        'monto_descuento',
    ];

    // --- Relaciones ---

    public function oferta()
    {
        return $this->belongsTo(Oferta::class, 'id_oferta', 'id_oferta');
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }
}