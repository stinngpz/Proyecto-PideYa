<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HorarioSucursal extends Model
{
    use HasFactory;

    protected $table = 'horarios_sucursal';
    protected $primaryKey = 'id_horario_sucursal';

    protected $fillable = [
        'id_sucursal',
        'dia_semana',
        'hora_apertura',
        'hora_cierre',
    ];

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones directas ---

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }
}