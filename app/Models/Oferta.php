<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Oferta extends Model
{
    use HasFactory;

    protected $table = 'ofertas';
    protected $primaryKey = 'id_oferta';

    protected $fillable = [
        'id_comercio',
        'nombre',
        'descripcion',
        'codigo_cupon',
        'tipo_descuento',
        'descuento',
        'fecha_inicio',
        'fecha_fin',
        'condiciones',
        'monto_minimo',
        'activa',
    ];

    // --- Relaciones ---

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function carritoItems()
    {
        return $this->hasMany(CarritoItem::class, 'id_oferta', 'id_oferta');
    }

    public function detallesPedido()
    {
        return $this->hasMany(DetallePedido::class, 'id_oferta', 'id_oferta');
    }

    public function ofertasAplicadas()
    {
        return $this->hasMany(OfertaAplicada::class, 'id_oferta', 'id_oferta');
    }

    public function ofertaProductos()
    {
        return $this->hasMany(OfertaProducto::class, 'id_oferta', 'id_oferta');
    }
}