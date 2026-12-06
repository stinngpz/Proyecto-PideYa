<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sucursal extends Model
{
    protected $table = 'sucursales';
    protected $primaryKey = 'id_sucursal';

    protected $fillable = [
        'id_zona',
        'nombre',
        'direccion',
        'latitud',
        'longitud',
        'telefono',
        'esta_activa',
    ];

    protected function casts(): array
    {
        return [
            'latitud' => 'float',
            'longitud' => 'float',
            'esta_activa' => 'boolean',
        ];
    }

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class, 'id_zona', 'id_zona');
    }

    public function pedidos()
    {
        return $this->hasMany(Pedido::class, 'id_sucursal', 'id_sucursal');
    }

    public function horarios()
    {
        return $this->hasMany(HorarioSucursal::class, 'id_sucursal', 'id_sucursal');
    }

    public function estaAbierta(): bool
    {
        if (!$this->esta_activa) {
            return false;
        }

        $fecha = now('America/Tegucigalpa');
        //$fecha = now('America/Tegucigalpa')->setTime(12, 0);
        $dias = array_keys(HorarioSucursal::DIAS);
        $hoy = $dias[$fecha->dayOfWeekIso - 1];
        $horario = $this->horarios->firstWhere('dia_semana', $hoy);

        if (!$horario) {
            return false;
        }

        $ahora = $fecha->format('H:i:s');

        // horario que pasa la medianoche, ej. 18:00 a 02:00
        if ($horario->hora_cierre < $horario->hora_apertura) {
            return $ahora >= $horario->hora_apertura || $ahora < $horario->hora_cierre;
        }

        return $ahora >= $horario->hora_apertura && $ahora < $horario->hora_cierre;
    }
}
