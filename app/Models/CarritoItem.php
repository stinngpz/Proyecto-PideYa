<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarritoItem extends Model
{
    use HasFactory;

    protected $table = 'carrito_items';
    protected $primaryKey = 'id_item';

    protected $fillable = [
        'id_carrito',
        'id_comercio',
        'id_comercio_producto',
        'cantidad',
        'id_oferta',
        'notas_comercio',
    ];

    // --- Relaciones ---

    public function carrito()
    {
        return $this->belongsTo(Carrito::class, 'id_carrito', 'id_carrito');
    }

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function comercioProducto()
    {
        return $this->belongsTo(ComercioProducto::class, 'id_comercio_producto', 'id_comercio_producto');
    }

    public function oferta()
    {
        return $this->belongsTo(Oferta::class, 'id_oferta', 'id_oferta');
    }

    public function opciones()
    {
        return $this->hasMany(CarritoItemOpcion::class, 'id_carrito_item', 'id_item');
    }
}