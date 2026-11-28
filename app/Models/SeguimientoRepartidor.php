<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SeguimientoRepartidor extends Model
{
    use HasFactory;

    protected $table = 'seguimiento_repartidor';
    protected $primaryKey = 'id_seguimiento_repartidor';

    protected $fillable = [
        'id_asignacion',
        'evento',
        'latitud',
        'longitud',
        'nota',
        'registrado_en',
    ];

    protected function casts(): array
    {
        return [
            'latitud' => 'decimal:7',
            'longitud' => 'decimal:7',
            'registrado_en' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones ---

    public function asignacion()
    {
        return $this->belongsTo(AsignacionPedido::class, 'id_asignacion', 'id_asignacion');
    }
}