<?php

namespace App\Http\Controllers;

use App\Http\Requests\CaiRequest;
use App\Models\Cai;
use App\Models\Comercio;
use App\Models\Factura;
use App\Models\Pedido;

// Pantalla "Facturación SAR" del admin: CAI de cada comercio y facturas emitidas
class CaiController extends Controller
{
    public function index()
    {
        $comercios = Comercio::orderBy('nombre')->get(['id_comercio', 'nombre', 'rtn']);
        $cais = Cai::with('comercio')->withCount('facturas')->orderByDesc('id_cai')->get();

        $facturas = Factura::with('pedido.comercio')
            ->orderByDesc('id_factura')
            ->paginate(15);

        // Pedidos entregados que todavía no tienen factura vigente
        $pendientes = Pedido::with('comercio')
            ->whereHas('estado', fn ($query) => $query->where('nombre', 'Entregado'))
            ->whereDoesntHave('facturas', fn ($query) => $query->where('estado', 'emitida'))
            ->orderByDesc('id_pedido')
            ->get();

        return view('admin.facturacion', compact('comercios', 'cais', 'facturas', 'pendientes'));
    }

    public function store(CaiRequest $request)
    {
        $datos = $request->validated();
        // El correlativo arranca justo antes del rango, la primera factura usa rango_inicial
        $datos['correlativo_actual'] = $datos['rango_inicial'] - 1;
        $datos['tipo_documento'] = '01';

        Cai::create($datos);

        return response()->json(['mensaje' => 'CAI registrado correctamente.'], 201);
    }

    // Activa o desactiva un CAI (no se edita: lo autoriza el SAR tal como está)
    public function alternar(Cai $cai)
    {
        $cai->update(['activo' => !$cai->activo]);

        return response()->json(['mensaje' => $cai->activo ? 'CAI activado.' : 'CAI desactivado.']);
    }

    public function destroy(Cai $cai)
    {
        if ($cai->facturas()->exists()) {
            return response()->json(['message' => 'No se puede eliminar: ya tiene facturas emitidas. Desactívalo.'], 422);
        }

        $cai->delete();

        return response()->json(['mensaje' => 'CAI eliminado correctamente.']);
    }
}
