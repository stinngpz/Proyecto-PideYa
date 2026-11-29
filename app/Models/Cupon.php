<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cupon extends Model
{
    use HasFactory;

    protected $table = 'cupones';
    protected $primaryKey = 'id_cupon';

    protected $fillable = [
        'codigo',
        'descripcion',
        'tipo_descuento',
        'valor',
        'monto_minimo',
        'limite_usos',
        'usos_actuales',
        'fecha_inicio',
        'fecha_fin',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
            'monto_minimo' => 'decimal:2',
            'limite_usos' => 'integer',
            'usos_actuales' => 'integer',
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'activo' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }
}