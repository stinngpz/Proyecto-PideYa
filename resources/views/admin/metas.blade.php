@extends('layouts.panel')

@section('titulo', 'PideYa - Metas de repartidores')

@php
    $campo = 'rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-900 dark:text-white';
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $sinMeta = $repartidores->whereNull('meta');
@endphp

@section('contenido')
<div class="space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Metas de repartidores</h1>
            <p class="mt-1 text-sm text-gray-500">
                Semana del {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}{{ $atras === 0 ? ' (actual)' : '' }}.
                Al cumplir su meta, el repartidor gana el bono.
            </p>
        </div>
        <div class="flex gap-4 text-sm font-semibold">
            @if ($atras < 12)
                <a href="{{ route('admin.metas.index', ['semana' => $atras + 1]) }}" class="text-[#459361]">← Semana anterior</a>
            @endif
            @if ($atras > 0)
                <a href="{{ route('admin.metas.index', ['semana' => $atras - 1]) }}" class="text-[#459361]">Semana siguiente →</a>
            @endif
        </div>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Repartidores con meta</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $conMeta }} <span class="text-base font-normal text-gray-500">de {{ $repartidores->count() }}</span></p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Metas cumplidas</p>
            <p class="mt-1 text-3xl font-bold text-[#459361]">{{ $cumplidas }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Entregas de la semana</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $entregas }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Bonos ganados</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">L {{ number_format($bonos, 2) }}</p>
        </div>
    </div>

    <div class="grid gap-5 xl:grid-cols-[1fr_20rem]">
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3">Repartidor</th>
                        <th class="px-4 py-3">Avance</th>
                        <th class="px-4 py-3">Meta</th>
                        <th class="px-4 py-3">Bono (L)</th>
                        <th class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($repartidores->whereNotNull('meta') as $r)
                        @php $f = 'meta-' . $r->meta->id_meta; @endphp
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-3">
                                <p class="font-medium text-gray-800 dark:text-white">{{ $r->usuario?->nombre }} {{ $r->usuario?->apellido }}</p>
                                <p class="text-xs text-gray-500">{{ $r->zona?->nombre ?? 'Sin zona' }}</p>
                            </td>
                            <td class="min-w-44 px-4 py-3">
                                <div class="h-2 rounded-full bg-gray-100 dark:bg-gray-700">
                                    <div class="h-2 rounded-full {{ $r->avance >= 100 ? 'bg-[#459361]' : 'bg-amber-500' }}" style="width: {{ $r->avance }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-gray-500">
                                    {{ $r->meta->entregas_realizadas }} de {{ $r->meta->meta_entregas }} entregas · {{ $r->avance }}%
                                    @if ($r->avance >= 100) <span class="font-semibold text-[#459361]">Cumplida</span> @endif
                                </p>
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" name="meta_entregas" form="{{ $f }}" value="{{ $r->meta->meta_entregas }}" min="1" max="500"
                                       aria-label="Meta de entregas" class="{{ $campo }} w-20">
                            </td>
                            <td class="px-4 py-3">
                                <input type="number" name="bono" form="{{ $f }}" value="{{ $r->meta->bono }}" min="0" step="0.01"
                                       aria-label="Bono" class="{{ $campo }} w-24">
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-3 font-semibold">
                                    <form id="{{ $f }}" data-fetch data-metodo="PUT" action="{{ route('admin.metas.update', $r->meta->id_meta) }}">
                                        @csrf
                                        <button class="text-[#459361]">Guardar</button>
                                    </form>
                                    <form data-fetch data-metodo="DELETE" data-confirmar="¿Quitar la meta de {{ $r->usuario?->nombre }}?"
                                          action="{{ route('admin.metas.destroy', $r->meta->id_meta) }}">
                                        @csrf
                                        <button class="text-red-600">Quitar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">Nadie tiene meta en esta semana.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Asignar meta: solo para la semana en curso --}}
        @if ($atras === 0)
            <form data-fetch action="{{ route('admin.metas.store') }}" class="{{ $tarjeta }} h-fit space-y-4">
                @csrf
                <h2 class="font-semibold text-gray-800 dark:text-white">Asignar meta</h2>
                @if ($sinMeta->isEmpty())
                    <p class="text-sm text-gray-500">Todos los repartidores aprobados ya tienen meta esta semana.</p>
                @else
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Repartidor</label>
                        <select name="id_repartidor" class="{{ $campo }} w-full py-2">
                            @foreach ($sinMeta as $r)
                                <option value="{{ $r->id_repartidor }}">{{ $r->usuario?->nombre }} {{ $r->usuario?->apellido }} · {{ $r->zona?->nombre ?? 'Sin zona' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Entregas</label>
                            <input type="number" name="meta_entregas" min="1" max="500" placeholder="30" class="{{ $campo }} w-full py-2">
                        </div>
                        <div>
                            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Bono (L)</label>
                            <input type="number" name="bono" min="0" step="0.01" placeholder="300" class="{{ $campo }} w-full py-2">
                        </div>
                    </div>
                    <p class="text-xs text-gray-500">Cuenta desde el lunes; las entregas que ya hizo esta semana se suman solas.</p>
                    <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Asignar</button>
                @endif
            </form>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
