<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class GrupoOpcion extends Model
{
    use HasFactory;

    protected $table = 'grupos_opciones';
    protected $primaryKey = 'id_grupo';

    protected $fillable = [
        'id_comercio_producto',
        'nombre',
        'tipo',
        'obligatorio',
        'max_opciones',
    ];

    protected function casts(): array
    {
        return [
            'obligatorio' => 'boolean',
            'max_opciones' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones ---

    public function comercioProducto()
    {
        return $this->belongsTo(ComercioProducto::class, 'id_comercio_producto', 'id_comercio_producto');
    }

    public function opciones()
    {
        return $this->hasMany(OpcionProducto::class, 'id_grupo', 'id_grupo');
    }
}