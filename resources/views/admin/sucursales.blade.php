@extends('layouts.panel')

@section('titulo', 'PideYa - Sucursales')

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Sucursales de los comercios</h1>
        <p class="mt-1 text-sm text-gray-500">Cada local con su zona, si está abierto ahora y lo que ha vendido en pedidos entregados.</p>
    </div>

    <form method="GET" class="flex flex-wrap gap-3">
        <select name="comercio" class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
            <option value="">Todos los comercios</option>
            @foreach ($comercios as $comercio)
                <option value="{{ $comercio->id_comercio }}" @selected((int) request('comercio') === $comercio->id_comercio)>{{ $comercio->nombre }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Sucursal</th>
                    <th class="px-4 py-3">Comercio</th>
                    <th class="px-4 py-3">Zona</th>
                    <th class="px-4 py-3">Teléfono</th>
                    <th class="px-4 py-3">Pedidos entregados</th>
                    <th class="px-4 py-3">Ventas</th>
                    <th class="px-4 py-3">Estado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($sucursales as $s)
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3">
                            <p class="font-semibold">{{ $s->nombre }}</p>
                            <p class="text-xs text-gray-500">{{ $s->direccion }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $s->comercio?->nombre }}</td>
                        <td class="px-4 py-3">{{ $s->zona?->nombre }}<p class="text-xs text-gray-500">{{ $s->zona?->ciudad?->nombre }}</p></td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $s->telefono }}</td>
                        <td class="px-4 py-3">{{ $s->pedidos_entregados }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold">L {{ number_format((float) $s->ventas, 2) }}</td>
                        <td class="px-4 py-3">
                            @if (!$s->esta_activa)
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600">Desactivada</span>
                            @elseif ($s->estaAbierta())
                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Abierta</span>
                            @else
                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Cerrada ahora</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-gray-500">No hay sucursales registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($sucursales->hasPages())
        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
            <span>Página {{ $sucursales->currentPage() }} de {{ $sucursales->lastPage() }}</span>
            <div class="flex gap-4 font-semibold text-[#459361]">
                @if ($sucursales->previousPageUrl()) <a href="{{ $sucursales->previousPageUrl() }}">Anterior</a> @endif
                @if ($sucursales->nextPageUrl()) <a href="{{ $sucursales->nextPageUrl() }}">Siguiente</a> @endif
            </div>
        </div>
    @endif
</div>
@endsection
