<?php

namespace App\Http\Controllers;

use App\Models\AsignacionPedido;
use App\Models\Comercio;
use App\Models\Sucursal;
use Illuminate\Http\Request;

// Seguimiento del admin: entregas de los repartidores y locales de cada comercio
class AdminSeguimientoController extends Controller
{
    public function asignaciones(Request $request)
    {
        $asignaciones = AsignacionPedido::with(['pedido.comercio', 'pedido.estado', 'repartidor.usuario'])
            ->when($request->filled('estado'), fn ($q) => $q->where('estado', $request->input('estado')))
            ->when($request->filled('buscar'), fn ($q) => $q->whereHas('repartidor.usuario',
                fn ($u) => $u->where(fn ($w) => $w->where('nombre', 'like', '%' . $request->input('buscar') . '%')
                    ->orWhere('apellido', 'like', '%' . $request->input('buscar') . '%'))))
            ->orderByDesc('fecha_asignacion')
            ->paginate(15)
            ->withQueryString();

        $resumen = AsignacionPedido::selectRaw('estado, count(*) as total')->groupBy('estado')->pluck('total', 'estado');

        return view('admin.asignaciones', compact('asignaciones', 'resumen'));
    }

    public function sucursales(Request $request)
    {
        $sucursales = Sucursal::with(['comercio', 'zona.ciudad', 'horarios'])
            ->withCount(['pedidos as pedidos_entregados' => fn ($q) => $q->whereNotNull('fecha_entrega')])
            ->withSum(['pedidos as ventas' => fn ($q) => $q->whereNotNull('fecha_entrega')], 'total')
            ->when($request->filled('comercio'), fn ($q) => $q->where('id_comercio', $request->integer('comercio')))
            ->orderBy('id_comercio')
            ->orderBy('nombre')
            ->paginate(15)
            ->withQueryString();

        $comercios = Comercio::orderBy('nombre')->get(['id_comercio', 'nombre']);

        return view('admin.sucursales', compact('sucursales', 'comercios'));
    }
}
