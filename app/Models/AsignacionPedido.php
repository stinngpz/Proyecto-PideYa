<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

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

    // Busca un repartidor disponible de la misma ciudad que la sucursal:
    public static function asignar(Pedido $pedido, ?int $idUsuarioAsigna = null): ?self
    {
        $pedido->loadMissing('sucursal.zona');
        $sucursal = $pedido->sucursal;

        // no se le vuelve a ofrecer a quien ya lo tuvo
        $yaLoTuvieron = self::where('id_pedido', $pedido->id_pedido)->pluck('id_repartidor');

        $candidatos = Repartidor::where('estado', 'disponible')
            ->where('estado_aprobacion', 'aprobado')
            ->whereNotIn('id_repartidor', $yaLoTuvieron)
            ->whereHas('zona', fn ($q) => $q->where('id_ciudad', $sucursal->zona?->id_ciudad))
            ->get();

        if ($candidatos->isEmpty()) {
            return null;
        }

        $elegido = $candidatos->sortBy(function ($r) use ($sucursal) {
            $distancia = $r->latitud_actual === null
                ? 999
                : ($r->latitud_actual - $sucursal->latitud) ** 2 + ($r->longitud_actual - $sucursal->longitud) ** 2;

            return ($r->id_zona == $sucursal->id_zona ? 0 : 1000) + $distancia;
        })->first();

        return DB::transaction(function () use ($pedido, $elegido, $idUsuarioAsigna) {
            $elegido->update(['estado' => 'ocupado']);

            return self::create([
                'id_pedido'         => $pedido->id_pedido,
                'id_repartidor'     => $elegido->id_repartidor,
                'id_usuario_asigna' => $idUsuarioAsigna,
                'estado'            => 'asignada',
                'fecha_asignacion'  => now(),
            ]);
        });
    }
}