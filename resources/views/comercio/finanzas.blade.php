@extends('layouts.panel')

@section('titulo', 'PideYa - Finanzas')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $periodos = ['mes' => 'Este mes', 'anterior' => 'Mes anterior', '30' => 'Últimos 30 días'];
@endphp

@section('contenido')
<div class="space-y-5">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Finanzas</h1>
            <p class="mt-1 text-sm text-gray-500">
                Lo que vendiste, la comisión de PideYa ({{ number_format($comercio->porcentaje_comision, 2) }} %) y lo que recibes. Solo cuentan pedidos entregados.
            </p>
        </div>
        <div class="flex gap-2">
            @foreach ($periodos as $clave => $texto)
                <a href="?periodo={{ $clave }}"
                   class="rounded-full border px-4 py-1.5 text-sm font-semibold {{ $periodo === $clave ? 'border-[#022c22] bg-[#022c22] text-white' : 'border-gray-200 text-gray-600 hover:border-gray-400 dark:border-gray-700 dark:text-gray-300' }}">{{ $texto }}</a>
            @endforeach
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Pedidos entregados</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $totales['pedidos'] }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Ventas</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">L {{ number_format($totales['ventas'], 2) }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Comisión PideYa</p>
            <p class="mt-1 text-3xl font-bold text-red-600">- L {{ number_format($totales['comision'], 2) }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Neto a recibir</p>
            <p class="mt-1 text-3xl font-bold text-green-700">L {{ number_format($totales['neto'], 2) }}</p>
        </div>
    </div>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Pedido</th>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3 text-right">Venta</th>
                    <th class="px-4 py-3 text-right">Comisión</th>
                    <th class="px-4 py-3 text-right">Neto</th>
                    <th class="px-4 py-3">Factura</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($filas as $fila)
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3">
                            <a href="{{ route('comercio.pedidos.show', $fila['pedido']->id_pedido) }}" class="font-semibold text-[#459361] hover:underline">#{{ $fila['pedido']->id_pedido }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $fila['pedido']->fecha_creacion?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-right">L {{ number_format($fila['venta'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-red-600">
                            - L {{ number_format($fila['comision'], 2) }}
                            <span class="text-xs text-gray-500">({{ number_format($fila['porcentaje'], 0) }} %)</span>
                        </td>
                        <td class="px-4 py-3 text-right font-semibold">L {{ number_format($fila['neto'], 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $fila['factura']?->numeroFormateado() ?? 'Sin factura' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No hay pedidos entregados en este periodo.</td></tr>
                @endforelse
            </tbody>
            @if ($filas->isNotEmpty())
                <tfoot class="border-t-2 border-gray-200 font-bold dark:border-gray-700">
                    <tr>
                        <td colspan="2" class="px-4 py-3">Total</td>
                        <td class="px-4 py-3 text-right">L {{ number_format($totales['ventas'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-red-600">- L {{ number_format($totales['comision'], 2) }}</td>
                        <td class="px-4 py-3 text-right text-green-700">L {{ number_format($totales['neto'], 2) }}</td>
                        <td></td>
                    </tr>
                </tfoot>
            @endif
        </table>
    </div>
</div>
@endsection
