<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cai extends Model
{
    use HasFactory;

    protected $table = 'cai';
    protected $primaryKey = 'id_cai';

    protected $fillable = [
        'id_comercio',
        'numero_cai',
        'establecimiento',
        'punto_emision',
        'tipo_documento',
        'rango_inicial',
        'rango_final',
        'correlativo_actual',
        'fecha_limite_emision',
        'activo',
        'fecha_registro',
    ];

    // --- Relaciones ---

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'id_cai', 'id_cai');
    }
}
