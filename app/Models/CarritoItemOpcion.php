<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CarritoItemOpcion extends Model
{
    use HasFactory;

    protected $table = 'carrito_item_opciones';
    protected $primaryKey = 'id_carrito_item';
    public $incrementing = false;

    protected $fillable = [
        'id_carrito_item',
        'id_opcion',
    ];

    // --- Relaciones ---

    public function carritoItem()
    {
        return $this->belongsTo(CarritoItem::class, 'id_carrito_item', 'id_item');
    }

    public function opcionProducto()
    {
        return $this->belongsTo(OpcionProducto::class, 'id_opcion', 'id_opcion');
    }
}
