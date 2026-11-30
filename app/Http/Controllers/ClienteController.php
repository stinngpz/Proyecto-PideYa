<?php

namespace App\Http\Controllers;

use App\Models\Comercio;

class ClienteController extends Controller
{
    public function inicio()
    {
        return view('cliente.inicio');
    }

    public function comercio(string $id)
    {
        $comercio = Comercio::where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', true)
            ->findOrFail($id, ['id_comercio', 'nombre', 'descripcion']);

        return view('cliente.comercio', compact('comercio'));
    }
}
