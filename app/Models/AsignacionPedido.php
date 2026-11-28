<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AsignacionPedido extends Model
{
    use HasFactory;

    protected $table = 'asignaciones_pedido';
    protected $primaryKey = 'id_asignacion';

    protected $fillable = [
        'id_pedido',
        'id_repartidor',
        'id_usuario_asigna',
        'estado',
        'fecha_asignacion',
        'fecha_respuesta',
        'motivo_rechazo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_asignacion' => 'datetime',
            'fecha_respuesta' => 'datetime',
            'es_vigente' => 'boolean',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones ---

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function repartidor()
    {
        return $this->belongsTo(Repartidor::class, 'id_repartidor', 'id_repartidor');
    }

    public function usuarioAsigna()
    {
        return $this->belongsTo(User::class, 'id_usuario_asigna', 'id_usuario');
    }
}