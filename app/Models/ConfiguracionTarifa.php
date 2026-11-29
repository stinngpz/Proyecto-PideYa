<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ConfiguracionTarifa extends Model
{
    use HasFactory;

    protected $table = 'configuracion_tarifas';
    protected $primaryKey = 'id_config';

    protected $fillable = [
        'id_ciudad',
        'tarifa_base',
        'costo_por_km',
        'km_incluidos',
        'distancia_maxima_km',
        'pago_repartidor_por_km',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'tarifa_base' => 'decimal:2',
            'costo_por_km' => 'decimal:2',
            'km_incluidos' => 'decimal:2',
            'distancia_maxima_km' => 'decimal:2',
            'pago_repartidor_por_km' => 'decimal:2',
            'activa' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones ---

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad', 'id_ciudad');
    }
}
