<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// Código de descuento que el cliente escribe al pagar
class Cupon extends Model
{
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
            'valor'        => 'decimal:2',
            'monto_minimo' => 'decimal:2',
            'fecha_inicio' => 'datetime',
            'fecha_fin'    => 'datetime',
            'activo'       => 'boolean',
        ];
    }

    public function pagos()
    {
        return $this->hasMany(Pago::class, 'id_cupon', 'id_cupon');
    }

    // Activo, dentro de sus fechas y sin pasar su límite de usos
    public function vigente(): bool
    {
        return $this->activo
            && now()->between($this->fecha_inicio, $this->fecha_fin)
            && ($this->limite_usos === null || $this->usos_actuales < $this->limite_usos);
    }
}
