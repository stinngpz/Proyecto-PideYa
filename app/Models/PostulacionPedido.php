<?php

namespace App\Models;

use App\Helpers\FlujoPedido;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class PostulacionPedido extends Model
{
    // Segundos desde el primer "Aceptar" en que otro "Aceptar" cuenta como "al mismo tiempo";
    // si nadie más acepta en ese lapso, se lo lleva el primero
    public const VENTANA_SEGUNDOS = 1;

    protected $table = 'postulaciones_pedido';
    protected $primaryKey = 'id_postulacion';

    protected $fillable = ['id_pedido', 'id_repartidor', 'distancia_km', 'estado', 'postulado_en'];

    protected function casts(): array
    {
        return [
            'distancia_km' => 'decimal:2',
            'postulado_en' => 'datetime',
        ];
    }

    public function pedido()
    {
        return $this->belongsTo(Pedido::class, 'id_pedido', 'id_pedido');
    }

    public function repartidor()
    {
        return $this->belongsTo(Repartidor::class, 'id_repartidor', 'id_repartidor');
    }

    // Cierra la ventana: si ya pasó el tiempo, gana el postulado más cercano a la sucursal.
    // lockForUpdate sobre el pedido hace que, si dos repartidores consultan a la vez, uno espere al otro.
    public static function resolver(int $idPedido): void
    {
        DB::transaction(function () use ($idPedido) {
            $pedido = Pedido::lockForUpdate()->find($idPedido);

            if (!$pedido || $pedido->asignaciones()->whereIn('estado', ['asignada', 'aceptada', 'completada'])->exists()) {
                return;
            }

            $postulados = self::where('id_pedido', $idPedido)->where('estado', 'postulado')->get();
            $primero = $postulados->min('postulado_en');

            if (!$primero || $primero->copy()->addSeconds(self::VENTANA_SEGUNDOS)->isFuture()) {
                return;
            }

            $ganador = $postulados
                ->filter(fn ($p) => $p->repartidor?->estado === 'disponible')
                ->sortBy([['distancia_km', 'asc'], ['postulado_en', 'asc']])
                ->first();

            if (!$ganador) {
                return;
            }

            AsignacionPedido::create([
                'id_pedido'        => $idPedido,
                'id_repartidor'    => $ganador->id_repartidor,
                'estado'           => 'aceptada',
                'fecha_asignacion' => now(),
                'fecha_respuesta'  => now(),
            ]);
            $ganador->repartidor->update(['estado' => 'ocupado']);
            FlujoPedido::cambiar($pedido, 'Asignado a Repartidor', $ganador->repartidor->id_usuario);
            $ganador->update(['estado' => 'ganador']);
            self::where('id_pedido', $idPedido)->where('id_postulacion', '!=', $ganador->id_postulacion)->update(['estado' => 'descartado']);
        });
    }
}
