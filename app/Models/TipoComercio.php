<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoComercio extends Model
{
    use HasFactory;

    protected $table = 'tipos_comercio';
    protected $primaryKey = 'id_tipo_comercio';

    protected $fillable = [
        'nombre',
        'icono',
    ];

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

}