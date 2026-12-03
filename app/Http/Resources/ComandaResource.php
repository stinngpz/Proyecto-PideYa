<?php

namespace App\Http\Resources;

use App\Helpers\FlujoPedido;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

// Formato JSON de una comanda (pedido) para la API del comercio
class ComandaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id_pedido,
            'estado'       => $this->estado?->nombre,
            'siguientes'   => FlujoPedido::siguientes($this->estado?->nombre),
            'fecha'        => $this->fecha_creacion?->toIso8601String(),
            'sucursal'     => $this->sucursal?->nombre,
            'cliente'      => trim($this->cliente?->nombre . ' ' . $this->cliente?->apellido),
            'entrega'      => [
                'direccion'     => $this->direccion_entrega,
                'instrucciones' => $this->instrucciones_entrega,
                'distancia_km'  => (float) $this->distancia_km,
            ],
            'productos'    => $this->detalles->map(fn ($d) => [
                'cantidad' => $d->cantidad,
                'nombre'   => $d->nombre_producto,
                'opciones' => $d->opciones->pluck('nombre_opcion'),
                'notas'    => $d->notas_comercio,
                'subtotal' => (float) $d->subtotal_linea,
            ]),
            'total'        => (float) $this->total,
        ];
    }
}
