<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Cabeceras HTTP que le piden al navegador protecciones extra en todas las páginas
class CabecerasSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        // Nadie puede meter PideYa dentro de un iframe de otro sitio (clickjacking)
        $respuesta->headers->set('X-Frame-Options', 'SAMEORIGIN');
        // El navegador no "adivina" el tipo de un archivo: un .jpg nunca se ejecuta como script
        $respuesta->headers->set('X-Content-Type-Options', 'nosniff');
        // A otros sitios solo se les dice de qué dominio viene el usuario, no la ruta completa
        $respuesta->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Solo PideYa puede pedir la ubicación (mapas); cámara y micrófono quedan bloqueados
        $respuesta->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=()');

        // Con HTTPS, el navegador recuerda usar siempre la conexión segura
        if ($request->isSecure()) {
            $respuesta->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $respuesta;
    }
}
