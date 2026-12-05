<?php

namespace App\Http\Controllers;

use App\Models\Carrito;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegistroRequest;
use App\Models\Comercio;
use App\Models\Especialidad;
use App\Models\Repartidor;
use App\Models\TipoComercio;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function formulario()
    {
        return view('auth.acceso', [
            'tipos'          => TipoComercio::orderBy('nombre')->get(),
            'especialidades' => Especialidad::orderBy('nombre')->get(),
        ]);
    }

    public function registrar(RegistroRequest $request)
    {
        $datos = $request->validated();

        $usuario = DB::transaction(function () use ($datos) {
            $usuario = User::create([
                'nombre'   => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'correo'   => $datos['correo'],
                'telefono' => $datos['telefono'],
                'password' => $datos['password'],
                'rol'      => $datos['rol'],
                'activo'   => true,
            ]);

            if ($datos['rol'] === 'comercio') {
                $comercio = Comercio::create([
                    'id_usuario'            => $usuario->id_usuario,
                    'id_tipo_comercio'      => $datos['id_tipo_comercio'],
                    'nombre'                => $datos['nombre_negocio'],
                    'rtn'                   => $datos['rtn'],
                    'descripcion'           => '',
                    'terminos_aceptados_at' => now(),
                ]);

                if ($datos['grupo'] === 'restaurante') {
                    $comercio->especialidades()->sync($datos['especialidades']);
                }
            }

            if ($datos['rol'] === 'repartidor') {
                Repartidor::create(['id_usuario' => $usuario->id_usuario]);
            }

            return $usuario;
        });

        Auth::login($usuario);
        $request->session()->regenerate();

        return $this->despuesDeEntrar($request, $usuario);
    }

    public function ingresar(LoginRequest $request)
    {
        // 5 intentos por correo+IP
        $clave = 'login:' . Str::lower($request->correo) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($clave, 5)) {
            $segundos = RateLimiter::availableIn($clave);

            return back()->withErrors(['correo' => "Demasiados intentos. Espera {$segundos} segundos e inténtalo de nuevo."])
                         ->onlyInput('correo');
        }

        $usuario = User::where('correo', $request->correo)->first();
        if ($usuario && !$usuario->activo && Hash::check($request->password, $usuario->password)) {
            return back()->withErrors(['correo' => 'Tu cuenta no está activa. Si ya enviaste tu solicitud, espera la aprobación del administrador.'])
                         ->onlyInput('correo');
        }

        $credenciales = [
            'correo'   => $request->correo,
            'password' => $request->password,
            'activo'   => true,
        ];

        if (!Auth::attempt($credenciales, $request->boolean('recordar'))) {
            RateLimiter::hit($clave, 60);

            return back()->withErrors(['correo' => 'Correo o contraseña incorrectos.'])
                         ->onlyInput('correo');
        }

        RateLimiter::clear($clave);
        $request->session()->regenerate();

        return $this->despuesDeEntrar($request, Auth::user());
    }

    // El cliente conserva el carrito que armó como invitado y vuelve a donde iba (por ejemplo, al checkout)
    private function despuesDeEntrar(Request $request, User $usuario)
    {
        if ($usuario->rol !== 'cliente') {
            return redirect()->route('panel');
        }

        Carrito::pasarACuenta($request, $usuario);

        return redirect()->intended(route('panel'));
    }

    public function panel()
    {
        return match (Auth::user()->rol) {
            'admin'      => redirect('/admin'),
            'comercio'   => redirect('/comercio'),
            'repartidor' => redirect('/repartidor'),
            default      => redirect('/cliente'),
        };
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/cliente');
    }
}