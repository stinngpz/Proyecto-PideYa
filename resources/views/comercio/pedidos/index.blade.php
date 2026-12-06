@extends('layouts.panel')

@section('titulo', 'PideYa - Pedidos')

@use('App\Helpers\FlujoPedido')

@php
    $pestana = 'whitespace-nowrap rounded-full border px-3 py-1.5 text-sm font-semibold';
    $activa = 'border-[#022c22] bg-[#022c22] text-white';
    $inactiva = 'border-gray-200 text-gray-600 hover:border-gray-400 dark:border-gray-700 dark:text-gray-300';
    $enlace = fn ($estado) => request()->fullUrlWithQuery(['estado' => $estado, 'page' => null]);
@endphp

@section('contenido')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Pedidos</h1>
            <p class="mt-1 text-sm text-gray-500">Acepta, prepara y entrega los pedidos de tus locales.</p>
        </div>

        <form method="GET" class="flex flex-wrap gap-2">
            <input type="hidden" name="estado" value="{{ $filtro }}">
            <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="# de pedido"
                   class="w-32 rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
            <select name="periodo" class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
                <option value="">Todas las fechas</option>
                <option value="hoy" @selected(request('periodo') === 'hoy')>Hoy</option>
                <option value="7" @selected(request('periodo') === '7')>Últimos 7 días</option>
                <option value="30" @selected(request('periodo') === '30')>Últimos 30 días</option>
            </select>
            <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
        </form>
    </div>

    <div class="flex gap-2 overflow-x-auto pb-1">
        <a href="{{ $enlace('activos') }}" class="{{ $pestana }} {{ $filtro === 'activos' ? $activa : $inactiva }}">
            Por atender ({{ $totalActivos }})
        </a>
        @foreach ($estados as $estado)
            <a href="{{ $enlace($estado->id_estado) }}" class="{{ $pestana }} {{ (string) $filtro === (string) $estado->id_estado ? $activa : $inactiva }}">
                {{ $estado->nombre }} ({{ $conteos[$estado->id_estado] ?? 0 }})
            </a>
        @endforeach
        <a href="{{ $enlace('todos') }}" class="{{ $pestana }} {{ $filtro === 'todos' ? $activa : $inactiva }}">Todos</a>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Pedido</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Sucursal</th>
                    <th class="px-4 py-3">Productos</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pedidos as $pedido)
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3 font-semibold">#{{ $pedido->id_pedido }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            {{ $pedido->fecha_creacion?->format('d/m/Y') }}
                            <p class="text-xs text-gray-500">{{ $pedido->fecha_creacion?->format('h:i a') }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $pedido->cliente?->nombre }} {{ $pedido->cliente?->apellido }}</td>
                        <td class="px-4 py-3">{{ $pedido->sucursal?->nombre }}</td>
                        <td class="px-4 py-3">{{ $pedido->detalles_count }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold">L {{ number_format($pedido->total, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold {{ FlujoPedido::color($pedido->estado?->nombre) }}">
                                {{ $pedido->estado?->nombre }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('comercio.pedidos.show', $pedido->id_pedido) }}" class="font-semibold text-[#459361] hover:underline">
                                {{ FlujoPedido::siguientes($pedido->estado?->nombre) || FlujoPedido::puedeMarcarListo($pedido) ? 'Atender' : 'Ver' }}
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-4 py-10 text-center text-gray-500">
                            No hay pedidos con este filtro. Cuando un cliente te compre, aparecerá aquí.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($pedidos->hasPages())
        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
            <span>Página {{ $pedidos->currentPage() }} de {{ $pedidos->lastPage() }}</span>
            <div class="flex gap-4 font-semibold text-[#459361]">
                @if ($pedidos->previousPageUrl()) <a href="{{ $pedidos->previousPageUrl() }}">Anterior</a> @endif
                @if ($pedidos->nextPageUrl()) <a href="{{ $pedidos->nextPageUrl() }}">Siguiente</a> @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
// Comandas en tiempo real: si entra un pedido nuevo, la lista se actualiza sola (después del sonido)
window.addEventListener('pideya-pedido-nuevo', () => setTimeout(() => location.reload(), 2500));
</script>
@endpush
