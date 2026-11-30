<?php

namespace App\Helpers;

// Deben coincidir con EstadoPedidoSeeder
class FlujoPedido
{
    public const ESTADOS = [
        'Pendiente'          => 'bg-amber-100 text-amber-800',
        'Aceptado'           => 'bg-blue-100 text-blue-800',
        'En preparación'     => 'bg-indigo-100 text-indigo-800',
        'Listo para recoger' => 'bg-purple-100 text-purple-800',
        'En camino'          => 'bg-cyan-100 text-cyan-800',
        'Entregado'          => 'bg-green-100 text-green-800',
        'Cancelado'          => 'bg-red-100 text-red-700',
    ];

    // Estado actual => estados a los que el comercio lo puede pasar
    public const TRANSICIONES_COMERCIO = [
        'Pendiente'      => ['Aceptado', 'Cancelado'],
        'Aceptado'       => ['En preparación', 'Cancelado'],
        'En preparación' => ['Listo para recoger'],
    ];

    public const ACCIONES = [
        'Aceptado'           => 'Aceptar',
        'En preparación'     => 'Empezar a preparar',
        'Listo para recoger' => 'Listo para recoger',
        'Cancelado'          => 'Rechazar',
    ];

    public const ACTIVOS = ['Pendiente', 'Aceptado', 'En preparación', 'Listo para recoger'];

    public static function color(?string $estado): string
    {
        return self::ESTADOS[$estado] ?? 'bg-gray-100 text-gray-700';
    }

    public static function siguientes(?string $estado): array
    {
        return self::TRANSICIONES_COMERCIO[$estado] ?? [];
    }
}
