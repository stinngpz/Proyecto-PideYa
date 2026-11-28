@extends('layouts.panel')

@section('titulo', 'PideYa - Reportes')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $periodos = ['hoy' => 'Hoy', 'ayer' => 'Ayer', '7' => '7 días', '30' => '30 días'];
@endphp

@section('contenido')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Reportes</h1>
            <p class="mt-1 text-sm text-gray-500">Cómo le va a tu negocio: {{ mb_strtolower($etiqueta) }}.</p>
        </div>
        <div class="flex gap-2">
            @foreach ($periodos as $clave => $texto)
                <a href="?periodo={{ $clave }}"
                   class="rounded-full border px-4 py-1.5 text-sm font-semibold {{ $periodo === (string) $clave ? 'border-[#022c22] bg-[#022c22] text-white' : 'border-gray-200 text-gray-600 hover:border-gray-400 dark:border-gray-700 dark:text-gray-300' }}">{{ $texto }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Pedidos</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $resumen['pedidos'] }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Ventas</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">L {{ number_format($resumen['ventas'], 2) }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Ticket promedio</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">L {{ number_format($resumen['ticket'], 2) }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Pedidos cancelados</p>
            <p class="mt-1 text-3xl font-bold {{ $resumen['cancelados'] ? 'text-red-600' : 'text-gray-800 dark:text-white' }}">{{ $resumen['cancelados'] }}</p>
        </div>
    </div>

    <div class="{{ $tarjeta }}">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="font-semibold text-gray-800 dark:text-white">{{ $porHora ? 'Pedidos por hora' : 'Pedidos y ventas por día' }}</h2>
            <p class="text-xs text-gray-500">No incluye pedidos cancelados.</p>
        </div>
        <div class="mt-4 h-72">
            <canvas id="grafica"></canvas>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-2">
        <div class="{{ $tarjeta }}">
            <h2 class="font-semibold text-gray-800 dark:text-white">Productos más vendidos</h2>
            <div class="mt-3 divide-y divide-gray-100 text-sm dark:divide-gray-700">
                @forelse ($topProductos as $indice => $producto)
                    <div class="flex items-center gap-3 py-2">
                        <span class="flex size-7 items-center justify-center rounded-full bg-[#F0E7E2] text-xs font-bold text-[#022c22]">{{ $indice + 1 }}</span>
                        <span class="flex-1 text-gray-800 dark:text-white">{{ $producto->nombre_producto }}</span>
                        <span class="text-gray-500">{{ $producto->unidades }} u.</span>
                        <span class="w-24 text-right font-semibold">L {{ number_format($producto->total, 2) }}</span>
                    </div>
                @empty
                    <p class="py-2 text-gray-500">Todavía no hay ventas en este periodo.</p>
                @endforelse
            </div>
        </div>

        <div class="{{ $tarjeta }}">
            <h2 class="font-semibold text-gray-800 dark:text-white">Ventas por sucursal</h2>
            <div class="mt-3 divide-y divide-gray-100 text-sm dark:divide-gray-700">
                @forelse ($porSucursal as $sucursal => $datos)
                    <div class="flex items-center gap-3 py-2">
                        <span class="flex-1 text-gray-800 dark:text-white">{{ $sucursal }}</span>
                        <span class="text-gray-500">{{ $datos['pedidos'] }} pedidos</span>
                        <span class="w-24 text-right font-semibold">L {{ number_format($datos['ventas'], 2) }}</span>
                    </div>
                @empty
                    <p class="py-2 text-gray-500">Todavía no hay ventas en este periodo.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const datos = @json($grafica);

new Chart(document.getElementById('grafica'), {
    data: {
        labels: datos.etiquetas,
        datasets: [
            { type: 'bar', label: 'Pedidos', data: datos.pedidos, backgroundColor: '#459361', borderRadius: 4, yAxisID: 'pedidos' },
            { type: 'line', label: 'Ventas (L)', data: datos.ventas, borderColor: '#022c22', backgroundColor: '#022c22', tension: 0.3, yAxisID: 'ventas' },
        ],
    },
    options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        scales: {
            pedidos: { position: 'left', beginAtZero: true, ticks: { precision: 0 }, title: { display: true, text: 'Pedidos' } },
            ventas: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, title: { display: true, text: 'Lempiras' } },
        },
    },
});
</script>
@endpush
