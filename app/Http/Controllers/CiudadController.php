<?php

namespace App\Http\Controllers;

use App\Http\Requests\CiudadRequest;
use App\Models\Ciudad;

// Ciudades donde opera PideYa; se manejan dentro de la pantalla "Ciudades y zonas"
class CiudadController extends Controller
{
    public function store(CiudadRequest $request)
    {
        Ciudad::create($request->validated() + ['activo' => true]);

        return response()->json(['mensaje' => 'Ciudad registrada correctamente.'], 201);
    }

    public function update(CiudadRequest $request, Ciudad $ciudad)
    {
        $ciudad->update($request->validated());

        return response()->json(['mensaje' => 'Ciudad actualizada correctamente.']);
    }

    // Una ciudad inactiva no aparece al registrar sucursales ni direcciones
    public function alternar(Ciudad $ciudad)
    {
        $ciudad->update(['activo' => !$ciudad->activo]);

        return response()->json(['mensaje' => $ciudad->activo ? 'Ciudad activada.' : 'Ciudad desactivada.']);
    }

    public function destroy(Ciudad $ciudad)
    {
        // La base no deja borrar una ciudad que todavía tiene zonas
        if ($ciudad->zonas()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: la ciudad tiene zonas. Desactívala en su lugar.'], 422);
        }

        $ciudad->delete();

        return response()->json(['mensaje' => 'Ciudad eliminada correctamente.']);
    }
}
