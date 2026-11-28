<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OpcionProducto extends Model
{
    use HasFactory;

    protected $table = 'opciones_producto';
    protected $primaryKey = 'id_opcion';

    protected $fillable = [
        'id_grupo',
        'nombre',
        'precio_adicional',
        'esta_disponible',
    ];

    protected function casts(): array
    {
        return [
            'precio_adicional' => 'decimal:2',
            'esta_disponible' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones ---

    public function grupo()
    {
        return $this->belongsTo(GrupoOpcion::class, 'id_grupo', 'id_grupo');
    }
}
