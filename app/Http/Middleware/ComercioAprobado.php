<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// Deja pasar solo a comercios aprobados (pedidos, menú, ofertas).
// Mientras está pendiente, el comercio solo puede completar su cuenta.
class ComercioAprobado
{
    public function handle(Request $request, Closure $next): Response
    {
        $comercio = $request->user()->comercio;

        if (!$comercio || $comercio->estado_aprobacion !== 'aprobado') {
            return redirect('/comercio')
                ->with('info', 'Esta sección se habilita cuando PideYa apruebe tu comercio.');
        }

        return $next($request);
    }
}
