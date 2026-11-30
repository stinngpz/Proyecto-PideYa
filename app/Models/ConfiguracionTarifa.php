<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ConfiguracionTarifa extends Model
{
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
            'tarifa_base'            => 'decimal:2',
            'costo_por_km'           => 'decimal:2',
            'km_incluidos'           => 'decimal:2',
            'distancia_maxima_km'    => 'decimal:2',
            'pago_repartidor_por_km' => 'decimal:2',
            'activa'                 => 'boolean',
        ];
    }

    public function ciudad()
    {
        return $this->belongsTo(Ciudad::class, 'id_ciudad', 'id_ciudad');
    }

    // si la ciudad no tiene tarifa se usa la general
    public static function paraCiudad(?int $idCiudad): ?self
    {
        return self::where('activa', true)->where('id_ciudad', $idCiudad)->first()
            ?? self::where('activa', true)->whereNull('id_ciudad')->first();
    }

    // base + km extra * costo por km
    public function costoEnvio(float $km): float
    {
        $kmCobrados = max(0, $km - (float) $this->km_incluidos);

        return round((float) $this->tarifa_base + $kmCobrados * (float) $this->costo_por_km, 2);
    }

    public function pagoRepartidor(float $km): float
    {
        return round($km * (float) $this->pago_repartidor_por_km, 2);
    }

    public function excedeDistancia(float $km): bool
    {
        return $this->distancia_maxima_km !== null && $km > (float) $this->distancia_maxima_km;
    }
}
