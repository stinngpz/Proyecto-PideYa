<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ApiLoginRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

// Tokens de Sanctum para que un comercio use la API de comandas (Postman, otra app, una tablet en cocina)
class AuthController extends Controller
{
    public function login(ApiLoginRequest $request)
    {
        $datos = $request->validated();

        $usuario = User::where('correo', $datos['correo'])->first();

        if (!$usuario || !Hash::check($datos['password'], $usuario->password) || !$usuario->activo) {
            return response()->json(['message' => 'Correo o contraseña incorrectos.'], 401);
        }

        if ($usuario->rol !== 'comercio' || $usuario->comercio?->estado_aprobacion !== 'aprobado') {
            return response()->json(['message' => 'La API de comandas es solo para comercios aprobados.'], 403);
        }

        $token = $usuario->createToken($datos['dispositivo'] ?? 'api-comandas')->plainTextToken;

        return response()->json(['token' => $token, 'tipo' => 'Bearer', 'comercio' => $usuario->comercio->nombre], 201);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['mensaje' => 'Sesión cerrada.']);
    }
}
