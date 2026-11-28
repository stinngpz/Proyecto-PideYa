@extends('layouts.panel')

@section('titulo', 'PideYa - Mi negocio')

@php
    $total = count($pasos);
    $porcentaje = (int) round($hechos * 100 / $total);
    $estado = $comercio->estado_aprobacion;
@endphp

@section('contenido')
<div class="space-y-6">

    @if (session('info'))
        <div class="rounded-lg bg-blue-50 px-4 py-3 text-sm text-blue-800">{{ session('info') }}</div>
    @endif

    {{-- Encabezado con el estado del comercio --}}
    <div class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center dark:border-gray-700 dark:bg-gray-800">
        @if ($comercio->logo)
            <img src="{{ asset('storage/' . $comercio->logo) }}" alt="Logo de {{ $comercio->nombre }}"
                 class="size-16 shrink-0 rounded-2xl border border-gray-200 object-cover">
        @else
            <span class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-[#022c22] text-2xl font-bold text-white">
                {{ mb_strtoupper(mb_substr($comercio->nombre, 0, 1)) }}
            </span>
        @endif
        <div class="min-w-0 flex-1">
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">{{ $comercio->nombre }}</h1>
            <p class="text-sm text-gray-500">
                {{ $comercio->tipo?->nombre }}
                @if ($comercio->especialidades->isNotEmpty())
                    ({{ $comercio->especialidades->pluck('nombre')->join(', ') }})
                @endif
                · RTN {{ $comercio->rtn }}
            </p>
        </div>
        @if ($estado === 'aprobado')
            <span class="rounded-full bg-green-100 px-3 py-1 text-sm font-semibold text-green-800">Aprobado</span>
        @else
            <span class="rounded-full bg-amber-100 px-3 py-1 text-sm font-semibold text-amber-800">En revisión</span>
        @endif
    </div>

    {{-- Pasos para completar la cuenta --}}
    @if ($hechos < $total)
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-semibold text-gray-800 dark:text-white">Completa tu cuenta para empezar a vender</h2>
                    <p class="text-sm text-gray-500">Llevas {{ $hechos }} de {{ $total }} pasos.</p>
                </div>
                <span class="text-2xl font-bold text-[#459361]">{{ $porcentaje }} %</span>
            </div>
            <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-gray-700">
                <div class="h-full rounded-full bg-[#459361]" style="width: {{ $porcentaje }}%"></div>
            </div>

            <ol class="mt-5 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($pasos as $numero => $paso)
                    <li class="flex gap-3 rounded-xl border p-4 {{ $paso['hecho'] ? 'border-green-200 bg-green-50 dark:border-green-900 dark:bg-green-900/20' : 'border-gray-200 dark:border-gray-700' }}">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full text-sm font-bold {{ $paso['hecho'] ? 'bg-[#459361] text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ $paso['hecho'] ? '✓' : $numero + 1 }}
                        </span>
                        <div class="min-w-0">
                            <p class="font-semibold text-gray-800 dark:text-white">{{ $paso['titulo'] }}</p>
                            <p class="text-xs text-gray-500">{{ $paso['descripcion'] }}</p>
                            @if (!$paso['hecho'] && $paso['ruta'])
                                <a href="{{ $paso['ruta'] }}" class="mt-1 inline-block text-sm font-semibold text-[#459361] hover:underline">Completar</a>
                            @elseif (!$paso['hecho'])
                                <p class="mt-1 text-xs font-semibold text-gray-400">
                                    {{ $loop->last ? 'Cuando completes lo demás' : 'Próximamente' }}
                                </p>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    {{-- Resumen de hoy --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Pedidos de hoy</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $resumen['pedidosHoy'] }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Ventas de hoy</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">L {{ number_format($resumen['ventasHoy'], 2) }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Sucursales</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $resumen['sucursales'] }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Abiertas ahora</p>
            <p class="mt-1 text-3xl font-bold {{ $resumen['abiertas'] ? 'text-green-700' : 'text-red-600' }}">
                {{ $resumen['abiertas'] }} <span class="text-base font-medium text-gray-500">de {{ $resumen['sucursales'] }}</span>
            </p>
        </div>
    </div>

    {{-- Estado de cada sucursal --}}
    <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold text-gray-800 dark:text-white">Estado de tus locales</h2>
            <a href="{{ route('comercio.horarios') }}" class="text-sm font-semibold text-[#459361] hover:underline">Editar horarios</a>
        </div>

        <div class="mt-3 divide-y divide-gray-100 dark:divide-gray-700">
            @forelse ($comercio->sucursales as $sucursal)
                <div class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div>
                        <p class="font-medium text-gray-800 dark:text-white">{{ $sucursal->nombre }}</p>
                        <p class="text-xs text-gray-500">{{ $sucursal->zona?->nombre }} · {{ $sucursal->direccion }}</p>
                    </div>
                    @if (!$sucursal->esta_activa)
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">Desactivada</span>
                    @elseif ($sucursal->horarios->isEmpty())
                        <span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">Sin horario</span>
                    @elseif ($sucursal->estaAbierta())
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Abierta</span>
                    @else
                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Cerrada</span>
                    @endif
                </div>
            @empty
                <p class="py-3 text-sm text-gray-500">
                    Todavía no tienes sucursales. <a href="{{ route('sucursales.index') }}" class="font-semibold text-[#459361] hover:underline">Agrega la primera</a>.
                </p>
            @endforelse
        </div>
    </div>
</div>
@endsection
