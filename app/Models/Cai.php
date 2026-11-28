<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Cai extends Model
{
    protected $table = 'cai';
    protected $primaryKey = 'id_cai';

    protected $fillable = [
        'id_comercio',
        'numero_cai',
        'establecimiento',
        'punto_emision',
        'tipo_documento',
        'rango_inicial',
        'rango_final',
        'correlativo_actual',
        'fecha_limite_emision',
        'activo',
        'fecha_registro',
    ];

    protected function casts(): array
    {
        return [
            'rango_inicial'        => 'integer',
            'rango_final'          => 'integer',
            'correlativo_actual'   => 'integer',
            'fecha_limite_emision' => 'date',
            'activo'               => 'boolean',
        ];
    }

    public function comercio()
    {
        return $this->belongsTo(Comercio::class, 'id_comercio', 'id_comercio');
    }

    public function facturas()
    {
        return $this->hasMany(Factura::class, 'id_cai', 'id_cai');
    }

    // Número que le toca a la próxima factura
    public function siguienteNumero(): int
    {
        return max($this->correlativo_actual + 1, $this->rango_inicial);
    }

    // Se puede usar si está activo, no ha vencido y le quedan números
    public function disponible(): bool
    {
        return $this->activo
            && $this->fecha_limite_emision->endOfDay()->isFuture()
            && $this->siguienteNumero() <= $this->rango_final;
    }

    public function restantes(): int
    {
        return max(0, $this->rango_final - $this->siguienteNumero() + 1);
    }

    // Formato SAR: establecimiento-punto-tipo-número de 8 dígitos (000-001-01-00000001)
    public function formatear(int $numero): string
    {
        return $this->establecimiento . '-' . $this->punto_emision . '-' . $this->tipo_documento . '-'
            . str_pad((string) $numero, 8, '0', STR_PAD_LEFT);
    }
}
