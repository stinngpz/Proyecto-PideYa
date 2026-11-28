<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Carrito extends Model
{
    use HasFactory;

    protected $table = 'carritos';
    protected $primaryKey = 'id_carrito';

    protected $fillable = [
        'id_cliente',
        'id_comercio',
        'expira_en',
    ];

    // --- Relaciones ---

    public function cliente()
    {
        return $this->belongsTo(Usuario::class, 'id_cliente', 'id_usuario');
    }

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function items()
    {
        return $this->hasMany(CarritoItem::class, 'id_carrito', 'id_carrito');
    }
}