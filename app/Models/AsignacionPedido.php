<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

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

    // Recorrido simulado (demo): se guarda una vez y la posición se calcula según el tiempo que pasó
    public function iniciarSimulacion(array $puntos, int $segundos, float $km, float $min): void
    {
        Cache::put('simulacion.' . $this->id_asignacion, [
            'puntos'   => $puntos,
            'inicio'   => microtime(true),
            'segundos' => $segundos,
            'km'       => $km,
            'min'      => $min,
        ], now()->addSeconds($segundos + 600));
    }

    public function terminarSimulacion(): void
    {
        Cache::forget('simulacion.' . $this->id_asignacion);
    }

    public function simulacion(): ?array
    {
        $sim = Cache::get('simulacion.' . $this->id_asignacion);

        if (!$sim) {
            return null;
        }

        $puntos = $sim['puntos'];
        $avance = min(1, (microtime(true) - $sim['inicio']) / $sim['segundos']);
        $i = $avance * (count($puntos) - 1);
        $a = $puntos[(int) floor($i)];
        $b = $puntos[(int) ceil($i)];
        $t = $i - floor($i);
        $actual = ['lat' => $a['lat'] + ($b['lat'] - $a['lat']) * $t, 'lng' => $a['lng'] + ($b['lng'] - $a['lng']) * $t];

        return [
            'posicion' => $actual,
            'ruta'     => array_merge([$actual], array_slice($puntos, (int) ceil($i))),
            'km'       => round($sim['km'] * (1 - $avance), 1),
            'min'      => (int) ceil($sim['min'] * (1 - $avance)),
            'termino'  => $avance >= 1,
        ];
    }
}