<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Zona extends Model
{
    protected $table = 'zonas';
    protected $primaryKey = 'id_zona';
    protected $fillable = ['nombre', 'id_ciudad'];

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad', 'id_ciudad');
    }

    public function sucursales()
    {
        return $this->hasMany(Sucursal::class, 'id_zona', 'id_zona');
    }

    public function direcciones()
    {
        return $this->hasMany(Direccion::class, 'id_zona', 'id_zona');
    }

    public function repartidores()
    {
        return $this->hasMany(Repartidor::class, 'id_zona', 'id_zona');
    }
}
