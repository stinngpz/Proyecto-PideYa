<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HorarioSucursal extends Model
{
    protected $table = 'horarios_sucursal';
    protected $primaryKey = 'id_horario_sucursal';

    protected $fillable = [
        'id_sucursal',
        'dia_semana',
        'hora_apertura',
        'hora_cierre',
    ];

    // Días en el orden de la semana; la clave es el valor del enum de la tabla
    public const DIAS = [
        'lunes'     => 'Lunes',
        'martes'    => 'Martes',
        'miercoles' => 'Miércoles',
        'jueves'    => 'Jueves',
        'viernes'   => 'Viernes',
        'sabado'    => 'Sábado',
        'domingo'   => 'Domingo',
    ];

    public function sucursal()
    {
        return $this->belongsTo(Sucursal::class, 'id_sucursal', 'id_sucursal');
    }
}
