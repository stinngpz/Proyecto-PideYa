@extends('layouts.panel')

@section('titulo', 'PideYa - Administrador')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
@endphp

@section('contenido')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Panel de control</h1>
        <div class="flex rounded-lg bg-gray-100 p-1 text-sm font-semibold dark:bg-gray-800">
            @foreach ([7 => '7 días', 30 => '30 días', 90 => '90 días'] as $valor => $texto)
                <a href="{{ route('admin.tablero', ['dias' => $valor]) }}"
                   class="rounded-md px-3 py-1.5 {{ $dias === $valor ? 'bg-white text-gray-800 shadow dark:bg-gray-700 dark:text-white' : 'text-gray-500' }}">{{ $texto }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Ventas de los comercios</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">L {{ number_format($ventasPeriodo, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">Pedidos entregados en {{ $dias }} días</p>
        </div>
        <a href="{{ route('admin.comisiones') }}" class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Ingreso de PideYa (comisiones)</p>
            <p class="mt-1 text-3xl font-bold text-[#459361]">L {{ number_format($comisionPeriodo, 2) }}</p>
            <p class="mt-1 text-xs text-gray-500">Ver detalle por comercio</p>
        </a>
        <a href="{{ route('admin.comercios', ['estado' => 'aprobado']) }}" class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Comercios aprobados</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $comerciosAprobados }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $comerciosPendientes }} pendientes de aprobación</p>
        </a>
        <a href="{{ route('admin.repartidores') }}" class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Repartidores aprobados</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $repartidoresAprobados }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ $repartidoresConectados }} conectados · {{ $usuariosTotal }} usuarios</p>
        </a>
    </div>

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="{{ $tarjeta }} xl:col-span-2">
            <h2 class="font-semibold text-gray-800 dark:text-white">Ingresos por día</h2>
            <div class="mt-4 h-72"><canvas id="grafica-dias"></canvas></div>
        </div>
        <div class="{{ $tarjeta }}">
            <h2 class="font-semibold text-gray-800 dark:text-white">Pedidos completados vs cancelados</h2>
            <div class="mt-4 h-72"><canvas id="grafica-estados"></canvas></div>
        </div>
    </div>

    <div class="grid gap-4 xl:grid-cols-2">
        <div class="{{ $tarjeta }}">
            <h2 class="font-semibold text-gray-800 dark:text-white">Ventas por comercio</h2>
            <div class="mt-4 h-80"><canvas id="grafica-comercios"></canvas></div>
        </div>

        <div class="{{ $tarjeta }}">
            <h2 class="font-semibold text-gray-800 dark:text-white">Top 5 comercios con más ventas</h2>
            <table class="mt-4 w-full text-left text-sm text-gray-700 dark:text-gray-300">
                <thead class="text-xs uppercase text-gray-500">
                    <tr>
                        <th class="py-2">#</th>
                        <th class="py-2">Comercio</th>
                        <th class="py-2 text-right">Pedidos</th>
                        <th class="py-2 text-right">Ventas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($top5 as $i => $fila)
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="py-3">
                                <span class="flex size-7 items-center justify-center rounded-full text-xs font-bold {{ $i === 0 ? 'bg-[#76BB20] text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-200' }}">{{ $i + 1 }}</span>
                            </td>
                            <td class="py-3 font-medium">{{ $fila->nombre }}</td>
                            <td class="py-3 text-right">{{ $fila->pedidos }}</td>
                            <td class="py-3 text-right font-semibold">L {{ number_format($fila->ventas, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-gray-500">No hay pedidos entregados en este periodo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const datos = @json($grafica);
const lempiras = (v) => 'L ' + Number(v).toLocaleString('es-HN', { minimumFractionDigits: 2 });

new Chart(document.getElementById('grafica-dias'), {
    type: 'line',
    data: {
        labels: datos.dias.etiquetas,
        datasets: [
            { label: 'Ventas', data: datos.dias.ventas, borderColor: '#022c22', backgroundColor: 'rgba(2,44,34,0.08)', fill: true, tension: 0.3 },
            { label: 'Comisión PideYa', data: datos.dias.comision, borderColor: '#76BB20', backgroundColor: '#76BB20', tension: 0.3 },
        ],
    },
    options: {
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: { tooltip: { callbacks: { label: (c) => `${c.dataset.label}: ${lempiras(c.parsed.y)}` } } },
        scales: { y: { beginAtZero: true, ticks: { callback: lempiras } } },
    },
});

new Chart(document.getElementById('grafica-estados'), {
    type: 'doughnut',
    data: {
        labels: ['Completados', 'Cancelados', 'En curso'],
        datasets: [{ data: datos.estados, backgroundColor: ['#459361', '#dc2626', '#f59e0b'] }],
    },
    options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } },
});

new Chart(document.getElementById('grafica-comercios'), {
    type: 'bar',
    data: {
        labels: datos.comercios.nombres,
        datasets: [{ label: 'Ventas', data: datos.comercios.ventas, backgroundColor: '#459361', borderRadius: 4 }],
    },
    options: {
        indexAxis: 'y',
        maintainAspectRatio: false,
        plugins: { legend: { display: false }, tooltip: { callbacks: { label: (c) => lempiras(c.parsed.x) } } },
        scales: { x: { beginAtZero: true, ticks: { callback: lempiras } } },
    },
});
</script>
@endpush
