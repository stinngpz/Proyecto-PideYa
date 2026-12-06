<?php

namespace App\Http\Controllers;

use App\Http\Requests\CuponRequest;
use App\Models\Cupon;

// Cupones que el cliente escribe en el checkout
class AdminCuponController extends Controller
{
    public function store(CuponRequest $request)
    {
        Cupon::create($request->validated() + [
            'monto_minimo'  => $request->input('monto_minimo') ?: 0,
            'usos_actuales' => 0,
            'activo'        => true,
        ]);

        return response()->json(['mensaje' => 'Cupón creado.'], 201);
    }

    public function alternar(Cupon $cupon)
    {
        $cupon->update(['activo' => !$cupon->activo]);

        return response()->json(['mensaje' => $cupon->activo ? 'Cupón reactivado.' : 'Cupón pausado.']);
    }

    // Uno que ya se usó queda pausado para no perder el registro en los pagos
    public function destroy(Cupon $cupon)
    {
        if ($cupon->pagos()->exists()) {
            $cupon->update(['activo' => false]);

            return response()->json(['mensaje' => 'El cupón ya se usó en pedidos, así que solo se pausó.']);
        }

        $cupon->delete();

        return response()->json(['mensaje' => 'Cupón eliminado.']);
    }
}
