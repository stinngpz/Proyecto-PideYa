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

    // Tarifa que se usa en una ciudad: la propia si está activa,
    // y si no tiene, la general (la que no tiene ciudad)
    public static function paraCiudad(?int $idCiudad): ?self
    {
        return self::where('activa', true)->where('id_ciudad', $idCiudad)->first()
            ?? self::where('activa', true)->whereNull('id_ciudad')->first();
    }

    // Costo de envío para una distancia: tarifa base + los km que pasen de los incluidos
    public function costoEnvio(float $km): float
    {
        $kmCobrados = max(0, $km - (float) $this->km_incluidos);

        return round((float) $this->tarifa_base + $kmCobrados * (float) $this->costo_por_km, 2);
    }

    // Lo que gana el repartidor por esa distancia
    public function pagoRepartidor(float $km): float
    {
        return round($km * (float) $this->pago_repartidor_por_km, 2);
    }

    // true si el pedido está más lejos de lo permitido
    public function excedeDistancia(float $km): bool
    {
        return $this->distancia_maxima_km !== null && $km > (float) $this->distancia_maxima_km;
    }
}
