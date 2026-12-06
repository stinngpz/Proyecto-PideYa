<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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

    // Descuento sobre lo que ya queda después de la oferta; 0 si no llega al mínimo
    public function montoPara(float $base): float
    {
        if ($base <= 0 || $base < (float) $this->monto_minimo) {
            return 0.0;
        }

        $monto = $this->tipo_descuento === 'porcentaje'
            ? $base * (float) $this->valor / 100
            : min((float) $this->valor, $base);

        return round($monto, 2);
    }

    public function etiqueta(): string
    {
        return $this->tipo_descuento === 'porcentaje'
            ? rtrim(rtrim(number_format((float) $this->valor, 2), '0'), '.') . '% OFF'
            : 'L ' . number_format((float) $this->valor, 0) . ' menos';
    }

    public function vigente(): bool
    {
        return $this->activo
            && now()->between($this->fecha_inicio, $this->fecha_fin)
            && ($this->limite_usos === null || $this->usos_actuales < $this->limite_usos);
    }
}
