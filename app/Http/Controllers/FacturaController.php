<?php

namespace App\Http\Controllers;

use App\Models\Factura;
use App\Models\Pedido;
use RuntimeException;

class FacturaController extends Controller
{
    // Emite la factura de un pedido desde la pantalla de facturación
    public function store(Pedido $pedido)
    {
        try {
            $factura = Factura::emitir($pedido);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['mensaje' => 'Factura ' . $factura->numeroFormateado() . ' emitida.'], 201);
    }

    // Factura lista para imprimir
    public function show(Factura $factura)
    {
        $factura->load(['cai', 'pedido.comercio', 'pedido.sucursal', 'pedido.detalles.opciones']);

        return view('admin.factura', compact('factura'));
    }

    // Una factura no se borra: se anula y el pedido puede volver a facturarse
    public function anular(Factura $factura)
    {
        if ($factura->estado === 'anulada') {
            return response()->json(['message' => 'La factura ya estaba anulada.'], 422);
        }

        $factura->update(['estado' => 'anulada']);

        return response()->json(['mensaje' => 'Factura ' . $factura->numeroFormateado() . ' anulada.']);
    }
}
