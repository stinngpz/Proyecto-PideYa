<?php

namespace App\Http\Controllers;

use App\Models\Comercio;
use App\Models\DetallePedido;
use App\Models\EstadoPedido;
use App\Models\Pedido;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

// Reportes de ventas y finanzas del comercio
class ComercioReporteController extends Controller
{
    private function comercioDe(Request $request): Comercio
    {
        return $request->user()->comercio
            ?? abort(403, 'Tu cuenta no tiene un comercio registrado.');
    }

    // Devuelve [desde, hasta, etiqueta] para el periodo elegido
    private function rango(string $periodo): array
    {
        return match ($periodo) {
            'ayer'     => [today()->subDay(), today()->subDay()->endOfDay(), 'Ayer'],
            '7'        => [today()->subDays(6), now()->endOfDay(), 'Últimos 7 días'],
            '30'       => [today()->subDays(29), now()->endOfDay(), 'Últimos 30 días'],
            'mes'      => [today()->startOfMonth(), now()->endOfDay(), 'Este mes'],
            'anterior' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth(), 'Mes anterior'],
            default    => [today(), now()->endOfDay(), 'Hoy'],
        };
    }

    public function reportes(Request $request)
    {
        $comercio = $this->comercioDe($request);
        $periodo = $request->input('periodo', 'hoy');
        [$desde, $hasta, $etiqueta] = $this->rango($periodo);

        $idCancelado = EstadoPedido::where('nombre', 'Cancelado')->value('id_estado');

        $pedidos = Pedido::where('id_comercio', $comercio->id_comercio)
            ->whereBetween('fecha_creacion', [$desde, $hasta])
            ->with('sucursal')
            ->get();

        $validos = $pedidos->where('id_estado', '!=', $idCancelado);

        $resumen = [
            'pedidos'    => $pedidos->count(),
            'cancelados' => $pedidos->count() - $validos->count(),
            'ventas'     => (float) $validos->sum('subtotal'),
            'ticket'     => $validos->count() ? $validos->sum('subtotal') / $validos->count() : 0,
        ];

        // Gráfica: por hora si es un solo día, por día si es un rango
        $porHora = in_array($periodo, ['hoy', 'ayer'], true);
        if ($porHora) {
            $etiquetas = array_map(fn ($h) => sprintf('%02dh', $h), range(0, 23));
            $grupos = $validos->groupBy(fn ($p) => (int) $p->fecha_creacion->format('G'));
            $claves = range(0, 23);
        } else {
            $claves = [];
            $etiquetas = [];
            for ($dia = $desde->copy(); $dia <= $hasta; $dia->addDay()) {
                $claves[] = $dia->toDateString();
                $etiquetas[] = $dia->format('d/m');
            }
            $grupos = $validos->groupBy(fn ($p) => $p->fecha_creacion->toDateString());
        }

        $grafica = [
            'etiquetas' => $etiquetas,
            'pedidos'   => array_map(fn ($k) => isset($grupos[$k]) ? $grupos[$k]->count() : 0, $claves),
            'ventas'    => array_map(fn ($k) => isset($grupos[$k]) ? round((float) $grupos[$k]->sum('subtotal'), 2) : 0, $claves),
        ];

        // Productos más vendidos del periodo
        $topProductos = DetallePedido::whereIn('id_pedido', $validos->pluck('id_pedido'))
            ->selectRaw('nombre_producto, sum(cantidad) as unidades, sum(subtotal_linea) as total')
            ->groupBy('nombre_producto')
            ->orderByDesc('unidades')
            ->limit(5)
            ->get();

        $porSucursal = $validos->groupBy(fn ($p) => $p->sucursal?->nombre ?? 'Sin sucursal')
            ->map(fn ($grupo) => ['pedidos' => $grupo->count(), 'ventas' => (float) $grupo->sum('subtotal')])
            ->sortByDesc('ventas');

        return view('comercio.reportes', compact('periodo', 'etiqueta', 'resumen', 'grafica', 'topProductos', 'porSucursal', 'porHora'));
    }

    public function finanzas(Request $request)
    {
        $comercio = $this->comercioDe($request);
        $periodo = $request->input('periodo', 'mes');
        [$desde, $hasta, $etiqueta] = $this->rango($periodo);

        $idEntregado = EstadoPedido::where('nombre', 'Entregado')->value('id_estado');

        // Solo los pedidos entregados generan dinero para el comercio
        $pedidos = Pedido::where('id_comercio', $comercio->id_comercio)
            ->where('id_estado', $idEntregado)
            ->whereBetween('fecha_creacion', [$desde, $hasta])
            ->with(['comision', 'facturas' => fn ($q) => $q->where('estado', 'emitida')])
            ->orderByDesc('fecha_creacion')
            ->get();

        $filas = $pedidos->map(function (Pedido $pedido) use ($comercio) {
            $venta = (float) $pedido->subtotal - (float) $pedido->descuento;
            // Si la comisión ya se registró se usa esa; si no, se calcula con el porcentaje del comercio
            $porcentaje = (float) ($pedido->comision?->porcentaje ?? $comercio->porcentaje_comision);
            $comision = (float) ($pedido->comision?->monto_comision ?? round($venta * $porcentaje / 100, 2));

            return [
                'pedido'     => $pedido,
                'venta'      => $venta,
                'porcentaje' => $porcentaje,
                'comision'   => $comision,
                'neto'       => $venta - $comision,
                'factura'    => $pedido->facturas->first(),
            ];
        });

        $totales = [
            'ventas'   => $filas->sum('venta'),
            'comision' => $filas->sum('comision'),
            'neto'     => $filas->sum('neto'),
            'pedidos'  => $filas->count(),
        ];

        return view('comercio.finanzas', compact('comercio', 'periodo', 'etiqueta', 'filas', 'totales'));
    }
}
