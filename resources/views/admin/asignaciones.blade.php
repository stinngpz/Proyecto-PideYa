@extends('layouts.panel')

@section('titulo', 'PideYa - Asignaciones')

@php
    $colores = [
        'asignada'   => 'bg-amber-100 text-amber-800',
        'aceptada'   => 'bg-cyan-100 text-cyan-800',
        'completada' => 'bg-green-100 text-green-800',
        'rechazada'  => 'bg-red-100 text-red-700',
        'cancelada'  => 'bg-gray-100 text-gray-600',
    ];
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Asignaciones de pedidos</h1>
        <p class="mt-1 text-sm text-gray-500">Qué repartidor tomó cada pedido y cómo terminó la entrega.</p>
    </div>

    <div class="flex flex-wrap gap-2 text-sm">
        @foreach ($colores as $estado => $color)
            <span class="rounded-full px-3 py-1 font-semibold {{ $color }}">{{ ucfirst($estado) }}: {{ $resumen[$estado] ?? 0 }}</span>
        @endforeach
    </div>

    <form method="GET" class="flex flex-wrap gap-3">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar repartidor"
               class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
        <select name="estado" class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
            <option value="">Todos los estados</option>
            @foreach (array_keys($colores) as $estado)
                <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ ucfirst($estado) }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Pedido</th>
                    <th class="px-4 py-3">Comercio</th>
                    <th class="px-4 py-3">Repartidor</th>
                    <th class="px-4 py-3">Asignado</th>
                    <th class="px-4 py-3">Respuesta</th>
                    <th class="px-4 py-3">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($asignaciones as $a)
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3">
                            <a href="{{ route('pedidos.show', $a->id_pedido) }}" class="font-semibold text-[#459361] hover:underline">#{{ $a->id_pedido }}</a>
                            <p class="text-xs text-gray-500">{{ $a->pedido?->estado?->nombre }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $a->pedido?->comercio?->nombre }}</td>
                        <td class="px-4 py-3">{{ $a->repartidor?->usuario?->nombre }} {{ $a->repartidor?->usuario?->apellido }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $a->fecha_asignacion?->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3">
                            {{ $a->fecha_respuesta?->format('d/m/Y H:i') ?? '—' }}
                            @if ($a->motivo_rechazo) <p class="text-xs text-red-600">{{ $a->motivo_rechazo }}</p> @endif
                        </td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $colores[$a->estado] ?? '' }}">{{ ucfirst($a->estado) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">No hay asignaciones con esos filtros.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($asignaciones->hasPages())
        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
            <span>Página {{ $asignaciones->currentPage() }} de {{ $asignaciones->lastPage() }}</span>
            <div class="flex gap-4 font-semibold text-[#459361]">
                @if ($asignaciones->previousPageUrl()) <a href="{{ $asignaciones->previousPageUrl() }}">Anterior</a> @endif
                @if ($asignaciones->nextPageUrl()) <a href="{{ $asignaciones->nextPageUrl() }}">Siguiente</a> @endif
            </div>
        </div>
    @endif
</div>
@endsection
