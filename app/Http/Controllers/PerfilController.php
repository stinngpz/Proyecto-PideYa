<?php

namespace App\Http\Controllers;

use App\Helpers\ArchivoHelper;
use App\Http\Requests\PerfilRequest;
use App\Http\Requests\TerceraEdadRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class PerfilController extends Controller
{
    public function editar()
    {
        return view('cliente.perfil', ['usuario' => Auth::user()]);
    }

    public function actualizar(PerfilRequest $request)
    {
        $datos = $request->validated();
        unset($datos['password_actual']);

        $request->user()->update($datos);

        return back()->with('exito', 'Tus datos se actualizaron correctamente.');
    }


    public function cambiarPassword(Request $request)
    {
        $request->validate([
            'password_actual' => ['required', 'current_password'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password' => $request->password]);

        return back()->with('exito', 'Tu contraseña se actualizó correctamente.');
    }

    // El cliente pide el descuento de tercera edad; queda pendiente hasta que el admin revise la identidad
    public function solicitarTerceraEdad(TerceraEdadRequest $request)
    {
        $usuario = $request->user();

        if ($usuario->tercera_edad_estado === 'aprobado') {
            return back()->with('exito', 'Tu descuento de tercera edad ya está aprobado.');
        }

        if ($usuario->foto_dni) {
            Storage::disk('local')->delete($usuario->foto_dni);
        }

        $usuario->update([
            'dni'                 => $request->validated('dni'),
            'fecha_nacimiento'    => $request->validated('fecha_nacimiento'),
            'foto_dni'            => ArchivoHelper::guardar($request->file('foto_dni'), 'tercera-edad'),
            'tercera_edad_estado' => 'pendiente',
            'tercera_edad_motivo' => null,
        ]);

        return back()->with('exito', 'Enviamos tu solicitud. Te avisaremos cuando el administrador revise tu identidad.');
    }
}
