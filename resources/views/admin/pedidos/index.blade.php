@extends('layouts.panel')

@section('titulo', 'PideYa - Pedidos')

@use('App\Helpers\FlujoPedido')

@php
    $campo = 'rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Todos los pedidos</h1>
        <p class="mt-1 text-sm text-gray-500">Pedidos de todos los comercios de PideYa.</p>
    </div>

    <form method="GET" class="flex flex-wrap gap-3">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="# de pedido" class="{{ $campo }} w-32">
        <select name="estado" class="{{ $campo }}">
            <option value="">Todos los estados</option>
            @foreach ($estados as $estado)
                <option value="{{ $estado->id_estado }}" @selected(request('estado') == $estado->id_estado)>{{ $estado->nombre }}</option>
            @endforeach
        </select>
        <select name="comercio" class="{{ $campo }}">
            <option value="">Todos los comercios</option>
            @foreach ($comercios as $comercio)
                <option value="{{ $comercio->id_comercio }}" @selected(request('comercio') == $comercio->id_comercio)>{{ $comercio->nombre }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Pedido</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Comercio</th>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Total</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pedidos as $pedido)
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3 font-semibold">#{{ $pedido->id_pedido }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $pedido->fecha_creacion?->format('d/m/Y h:i a') }}</td>
                        <td class="px-4 py-3">{{ $pedido->comercio?->nombre }}
                            <p class="text-xs text-gray-500">{{ $pedido->sucursal?->nombre }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $pedido->cliente?->nombre }} {{ $pedido->cliente?->apellido }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold">L {{ number_format($pedido->total, 2) }}</td>
                        <td class="px-4 py-3">
                            <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-xs font-semibold {{ FlujoPedido::color($pedido->estado?->nombre) }}">{{ $pedido->estado?->nombre }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('pedidos.show', $pedido) }}" class="font-semibold text-[#459361] hover:underline">Ver</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">No hay pedidos con este filtro.</td></tr>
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
