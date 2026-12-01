<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Especialidad;

class EspecialidadController extends Controller
{
    public function index()
    {
        return Especialidad::whereHas('comercios', fn ($q) => $q
                ->where('estado_aprobacion', 'aprobado')
                ->where('esta_activado', true))
            ->orderBy('nombre')
            ->get(['id_especialidad', 'nombre'])
            ->map(fn ($e) => ['id' => $e->id_especialidad, 'nombre' => $e->nombre]);
    }
}
