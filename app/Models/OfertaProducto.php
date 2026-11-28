<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OfertaProducto extends Model
{
    use HasFactory;

    protected $table = 'oferta_productos';
    protected $primaryKey = 'id_oferta';
    public $incrementing = false;

    protected $fillable = [
        'id_oferta',
        'id_comercio_producto',
    ];

    // --- Relaciones ---

    public function oferta()
    {
        return $this->belongsTo(Oferta::class, 'id_oferta', 'id_oferta');
    }

    public function comercioProducto()
    {
        return $this->belongsTo(ComercioProducto::class, 'id_comercio_producto', 'id_comercio_producto');
    }
}
