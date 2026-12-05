<?php

namespace App\Http\Controllers;

use App\Models\Comercio;
use Illuminate\Support\Facades\Auth;

class ClienteController extends Controller
{
    public function inicio()
    {
        if ($this->noEsCliente()) {
            return redirect()->route('panel');
        }

        return view('cliente.inicio');
    }

    public function comercio(string $id)
    {
        if ($this->noEsCliente()) {
            return redirect()->route('panel');
        }

        $comercio = Comercio::where('estado_aprobacion', 'aprobado')
            ->where('esta_activado', true)
            ->findOrFail($id, ['id_comercio', 'nombre', 'descripcion']);

        return view('cliente.comercio', compact('comercio'));
    }

    // La tienda es para invitados y clientes; admin, comercio y repartidor van a su panel
    private function noEsCliente(): bool
    {
        return Auth::check() && Auth::user()->rol !== 'cliente';
    }
}
