<?php

namespace App\Helpers;

use App\Models\EstadoPedido;
use App\Models\HistorialEstado;
use App\Models\Pedido;
use App\Models\User;
use Illuminate\Support\Facades\DB;

// Estados de la rúbrica: Recibido -> En Cocina -> Asignado a Repartidor -> En Ruta -> Entregado.
// Deben coincidir con EstadoPedidoSeeder (toma los nombres de aquí)
class FlujoPedido
{
    public const ESTADOS = [
        'Recibido'              => 'bg-amber-100 text-amber-800',
        'En Cocina'             => 'bg-indigo-100 text-indigo-800',
        'Asignado a Repartidor' => 'bg-purple-100 text-purple-800',
        'En Ruta'               => 'bg-cyan-100 text-cyan-800',
        'Entregado'             => 'bg-green-100 text-green-800',
        'Cancelado'             => 'bg-red-100 text-red-700',
    ];

    // El comercio solo decide al recibir: aceptar (manda a cocina y pide repartidor) o rechazar.
    // Después avisa que está listo; Asignado, En Ruta y Entregado los mueve el repartidor.
    public const TRANSICIONES_COMERCIO = [
        'Recibido' => ['En Cocina', 'Cancelado'],
    ];

    public const ACCIONES = [
        'En Cocina' => 'Aceptar y enviar a cocina',
        'Cancelado' => 'Rechazar',
    ];

    // Pedidos que el comercio todavía tiene en curso
    public const ACTIVOS = ['Recibido', 'En Cocina', 'Asignado a Repartidor'];

    public static function color(?string $estado): string
    {
        return self::ESTADOS[$estado] ?? 'bg-gray-100 text-gray-700';
    }

    public static function siguientes(?string $estado): array
    {
        return self::TRANSICIONES_COMERCIO[$estado] ?? [];
    }

    // Ya aceptado y sin recoger: el comercio puede avisar que está listo una sola vez
    public static function puedeMarcarListo(Pedido $pedido): bool
    {
        return $pedido->fecha_listo === null
            && in_array($pedido->estado?->nombre, ['En Cocina', 'Asignado a Repartidor'], true);
    }

    public static function marcarListo(Pedido $pedido): string
    {
        if (!self::puedeMarcarListo($pedido)) {
            throw new \DomainException('Este pedido ya no se puede marcar como listo.');
        }

        $pedido->update(['fecha_listo' => now()]);

        return 'Pedido #' . $pedido->id_pedido . ' listo para recoger. ' . ($pedido->estado->nombre === 'Asignado a Repartidor'
            ? 'Se avisó al repartidor.'
            : 'El repartidor lo verá en cuanto acepte.');
    }

    // Cambia el estado del pedido y lo deja en el historial
    public static function cambiar(Pedido $pedido, string $nombre, int $idUsuario): void
    {
        $nuevo = EstadoPedido::where('nombre', $nombre)->firstOrFail();

        DB::transaction(function () use ($pedido, $nuevo, $idUsuario) {
            HistorialEstado::create([
                'id_pedido'       => $pedido->id_pedido,
                'estado_anterior' => $pedido->id_estado,
                'nuevo_estado'    => $nuevo->id_estado,
                'id_usuario'      => $idUsuario,
                'fecha_cambio'    => now(),
            ]);

            $pedido->update(['id_estado' => $nuevo->id_estado]);
        });
    }

    // Paso que da el comercio (desde su panel o desde la API): valida que el paso le toque,
    // devuelve el stock si se cancela y busca repartidor al aceptar
    public static function avanzarPorComercio(Pedido $pedido, string $destino, User $usuario, ?string $motivo = null): string
    {
        if (!in_array($destino, self::siguientes($pedido->estado?->nombre), true)) {
            throw new \DomainException('Este pedido ya no se puede pasar a "' . $destino . '".');
        }

        DB::transaction(function () use ($pedido, $destino, $usuario, $motivo) {
            self::cambiar($pedido, $destino, $usuario->id_usuario);

            if ($destino === 'Cancelado') {
                $pedido->update(['motivo_cancelacion' => $motivo]);
                $pedido->devolverStock();
            }
        });

        $mensaje = 'Pedido #' . $pedido->id_pedido . ': ' . $destino . '.';

        // Al aceptar, el pedido les aparece a todos los repartidores disponibles de la zona
        if ($destino === 'En Cocina') {
            $avisados = $pedido->repartidoresElegibles()->count();
            $mensaje .= $avisados > 0
                ? ' Se avisó a ' . $avisados . ' ' . ($avisados === 1 ? 'repartidor' : 'repartidores') . ' de la zona.'
                : ' No hay repartidores libres en la zona ahora; le aparecerá al primero que se conecte.';
        }

        return $mensaje;
    }
}
