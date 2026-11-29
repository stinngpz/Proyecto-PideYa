<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class HistorialEstado extends Model
{
    use HasFactory;

    protected $table = 'historial_estado';
    protected $primaryKey = 'id_historial';

    protected $fillable = [
        'id_pedido',
        'estado_anterior',
        'nuevo_estado',
        'id_usuario',
        'fecha_cambio',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cambio' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return $this->primaryKey;
    }

    // --- Relaciones directas ---

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function estadoAnterior()
    {
        return $this->belongsTo(EstadoPedido::class, 'estado_anterior', 'id_estado');
    }

    public function nuevoEstado()
    {
        return $this->belongsTo(EstadoPedido::class, 'nuevo_estado', 'id_estado');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'id_usuario', 'id_usuario');
    }
}