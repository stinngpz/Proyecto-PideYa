<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Hamburguesas, Pizza, Cafe...
class Especialidad extends Model
{
    protected $table = 'especialidades';
    protected $primaryKey = 'id_especialidad';
    protected $fillable = ['nombre'];

    public function comercios()
    {
        return $this->belongsToMany(Comercio::class, 'comercio_especialidad', 'id_especialidad', 'id_comercio');
    }
}
