<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Lo que vende un restaurante (Hamburguesas, Pizza, Café...).
// Es lo que el cliente ve como "Comidas" para filtrar restaurantes.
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
