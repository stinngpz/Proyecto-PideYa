@extends('layouts.panel')

@section('titulo', 'PideYa - Tarifas de envío')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-2 py-1 dark:bg-gray-900 dark:text-white';
@endphp

@section('contenido')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Tarifas de envío</h1>
        <p class="mt-1 text-sm text-gray-500">
            Envío = tarifa base + (km del pedido − km incluidos) × costo por km.
            Si una ciudad no tiene tarifa propia, se usa la general.
        </p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    {{-- Nueva tarifa --}}
    <form data-fetch action="{{ route('admin.tarifas.store') }}"
          class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-3 lg:grid-cols-7 lg:items-end dark:border-gray-700 dark:bg-gray-800">
        @csrf
        <div class="sm:col-span-3 lg:col-span-1">
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Ciudad</label>
            <select name="id_ciudad" class="{{ $campo }} py-2">
                <option value="">General (todas)</option>
                @foreach ($ciudades as $ciudad)
                    <option value="{{ $ciudad->id_ciudad }}">{{ $ciudad->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Tarifa base (L)</label>
            <input type="number" name="tarifa_base" min="0" step="0.01" required class="{{ $campo }} py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Costo por km (L)</label>
            <input type="number" name="costo_por_km" min="0" step="0.01" required class="{{ $campo }} py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Km incluidos</label>
            <input type="number" name="km_incluidos" min="0" step="0.1" value="0" required class="{{ $campo }} py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Distancia máx. (km)</label>
            <input type="number" name="distancia_maxima_km" min="0" step="0.1" placeholder="Sin límite" class="{{ $campo }} py-2">
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Pago repartidor/km (L)</label>
            <input type="number" name="pago_repartidor_por_km" min="0" step="0.01" required class="{{ $campo }} py-2">
        </div>
        <div class="flex items-center gap-3">
            <label class="flex items-center gap-2 text-sm dark:text-gray-300">
                <input type="checkbox" name="activa" value="1" checked> Activa
            </label>
            <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Agregar</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3">Ciudad</th>
                    <th class="px-4 py-3">Base (L)</th>
                    <th class="px-4 py-3">Por km (L)</th>
                    <th class="px-4 py-3">Km incluidos</th>
                    <th class="px-4 py-3">Máx. km</th>
                    <th class="px-4 py-3">Repartidor/km (L)</th>
                    <th class="px-4 py-3">Ejemplo 5 km</th>
                    <th class="px-4 py-3">Activa</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($tarifas as $t)
                    @php $f = 'editar-' . $t->id_config; @endphp
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="px-4 py-3">
                            <select name="id_ciudad" form="{{ $f }}" class="{{ $campo }} min-w-36">
                                <option value="">General (todas)</option>
                                @foreach ($ciudades as $ciudad)
                                    <option value="{{ $ciudad->id_ciudad }}" @selected($t->id_ciudad == $ciudad->id_ciudad)>{{ $ciudad->nombre }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-3"><input type="number" name="tarifa_base" form="{{ $f }}" value="{{ $t->tarifa_base }}" min="0" step="0.01" class="{{ $campo }} w-24"></td>
                        <td class="px-4 py-3"><input type="number" name="costo_por_km" form="{{ $f }}" value="{{ $t->costo_por_km }}" min="0" step="0.01" class="{{ $campo }} w-24"></td>
                        <td class="px-4 py-3"><input type="number" name="km_incluidos" form="{{ $f }}" value="{{ $t->km_incluidos }}" min="0" step="0.1" class="{{ $campo }} w-20"></td>
                        <td class="px-4 py-3"><input type="number" name="distancia_maxima_km" form="{{ $f }}" value="{{ $t->distancia_maxima_km }}" min="0" step="0.1" placeholder="—" class="{{ $campo }} w-20"></td>
                        <td class="px-4 py-3"><input type="number" name="pago_repartidor_por_km" form="{{ $f }}" value="{{ $t->pago_repartidor_por_km }}" min="0" step="0.01" class="{{ $campo }} w-24"></td>
                        <td class="px-4 py-3 whitespace-nowrap">
                            L {{ number_format($t->costoEnvio(5), 2) }}
                            <p class="text-xs text-gray-500">repartidor L {{ number_format($t->pagoRepartidor(5), 2) }}</p>
                        </td>
                        <td class="px-4 py-3"><input type="checkbox" name="activa" form="{{ $f }}" value="1" @checked($t->activa)></td>
                        <td class="px-4 py-3">
                            <div class="flex gap-3 font-semibold">
                                <form id="{{ $f }}" data-fetch data-metodo="PUT" action="{{ route('admin.tarifas.update', $t) }}">
                                    @csrf
                                    <button class="text-[#459361]">Guardar</button>
                                </form>
                                <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar esta tarifa?"
                                      action="{{ route('admin.tarifas.destroy', $t) }}">
                                    @csrf
                                    <button class="text-red-600">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="9" class="px-4 py-6 text-center text-gray-500">No hay tarifas. Agrega primero la general.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
