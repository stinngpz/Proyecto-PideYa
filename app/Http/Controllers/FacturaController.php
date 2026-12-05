<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Pedido;
use RuntimeException;

class FacturaController extends Controller
{
    public function store(Pedido $pedido)
    {
        try {
            $factura = Factura::emitir($pedido);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['mensaje' => 'Factura ' . $factura->numeroFormateado() . ' emitida.'], 201);
    }

    public function show(Factura $factura)
    {
        $factura->load(['cai', 'pedido.comercio', 'pedido.sucursal', 'pedido.detalles.opciones']);

        return view('admin.factura', compact('factura'));
    }

    // no se borra, se anula
    public function anular(Factura $factura)
    {
        if ($factura->estado === 'anulada') {
            return response()->json(['message' => 'La factura ya estaba anulada.'], 422);
        }

        $factura->update(['estado' => 'anulada']);

        return response()->json(['mensaje' => 'Factura ' . $factura->numeroFormateado() . ' anulada.']);
    }
}
