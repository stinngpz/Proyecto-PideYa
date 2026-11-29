<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetaRepartidor extends Model
{
    use HasFactory;

    protected $table = 'metas_repartidor';
    protected $primaryKey = 'id_meta';

    protected $fillable = [
        'id_repartidor',
        'fecha_inicio',
        'fecha_fin',
        'meta_entregas',
        'entregas_realizadas',
        'bono',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'meta_entregas' => 'integer',
            'entregas_realizadas' => 'integer',
            'bono' => 'decimal:2',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones  ---

    public function repartidor()
    {
        return $this->belongsTo(Repartidor::class, 'id_repartidor', 'id_repartidor');
    }
}