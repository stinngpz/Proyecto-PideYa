@extends('layouts.panel')

@section('titulo', 'PideYa - Extras de ' . $item->producto?->nombre)

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white';
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <a href="{{ route('comercio.menu') }}" class="text-sm font-semibold text-[#459361]">← Volver al menú</a>
        <h1 class="mt-2 text-xl font-semibold text-gray-800 dark:text-white">Extras de {{ $item->producto?->nombre }}</h1>
        <p class="mt-1 text-sm text-gray-500">
            Precio base L {{ number_format($item->precio, 2) }}. Arma grupos como "Término de la carne" o "Ingredientes extra";
            el cliente los elige al agregar el producto al carrito.
        </p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <div class="grid gap-5 xl:grid-cols-[1fr_22rem]">
        <div class="space-y-5">
            @forelse ($item->grupos as $grupo)
                @php $g = 'grupo-' . $grupo->id_grupo; @endphp
                <div class="{{ $tarjeta }} space-y-4">
                    {{-- Datos del grupo --}}
                    <div class="flex flex-wrap items-end gap-3" x-data="{ tipo: @js($grupo->tipo) }">
                        <label class="min-w-48 flex-1 text-xs text-gray-500">
                            Nombre del grupo
                            <input type="text" name="nombre" form="{{ $g }}" value="{{ $grupo->nombre }}" maxlength="120" class="{{ $campo }} mt-0.5">
                        </label>
                        <label class="text-xs text-gray-500">
                            El cliente elige
                            <select name="tipo" form="{{ $g }}" x-model="tipo" class="{{ $campo }} mt-0.5">
                                <option value="unica">Una sola opción</option>
                                <option value="multiple">Varias opciones</option>
                            </select>
                        </label>
                        <label class="text-xs text-gray-500" x-show="tipo === 'multiple'">
                            Máximo
                            <input type="number" name="max_opciones" form="{{ $g }}" value="{{ $grupo->max_opciones }}" min="1" max="20" placeholder="Todas" class="{{ $campo }} mt-0.5 w-24">
                        </label>
                        <label class="flex items-center gap-2 pb-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="checkbox" name="obligatorio" value="1" form="{{ $g }}" @checked($grupo->obligatorio) class="size-4 rounded">
                            Obligatorio
                        </label>
                        <div class="flex items-center gap-3 pb-2 text-sm font-semibold">
                            <form id="{{ $g }}" data-fetch data-metodo="PUT" action="{{ route('comercio.extras.update', $grupo->id_grupo) }}">
                                @csrf
                                <button class="text-[#459361]">Guardar</button>
                            </form>
                            <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar el grupo «{{ $grupo->nombre }}» y todas sus opciones?"
                                  action="{{ route('comercio.extras.destroy', $grupo->id_grupo) }}">
                                @csrf
                                <button class="text-red-600">Eliminar</button>
                            </form>
                        </div>
                    </div>

                    {{-- Opciones del grupo --}}
                    <div class="divide-y divide-gray-100 rounded-xl border border-gray-100 dark:divide-gray-700 dark:border-gray-700">
                        @foreach ($grupo->opciones as $opcion)
                            @php $o = 'opcion-' . $opcion->id_opcion; @endphp
                            <div class="flex flex-wrap items-center gap-3 px-3 py-2 {{ $opcion->esta_disponible ? '' : 'opacity-60' }}">
                                <input type="text" name="nombre" form="{{ $o }}" value="{{ $opcion->nombre }}" maxlength="120" aria-label="Nombre de la opción"
                                       class="{{ $campo }} min-w-40 flex-1">
                                <label class="flex items-center gap-1 text-xs text-gray-500">
                                    <span class="whitespace-nowrap">+ L</span>
                                    <input type="number" name="precio_adicional" form="{{ $o }}" value="{{ $opcion->precio_adicional }}" min="0" step="0.01"
                                           aria-label="Precio extra" class="{{ $campo }} w-24">
                                </label>
                                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                    <input type="checkbox" name="esta_disponible" value="1" form="{{ $o }}" @checked($opcion->esta_disponible) class="size-4 rounded">
                                    Disponible
                                </label>
                                <div class="flex items-center gap-3 text-sm font-semibold">
                                    <form id="{{ $o }}" data-fetch data-metodo="PUT" action="{{ route('comercio.opciones.update', $opcion->id_opcion) }}">
                                        @csrf
                                        <button class="text-[#459361]">Guardar</button>
                                    </form>
                                    <form data-fetch data-metodo="DELETE" data-confirmar="¿Quitar «{{ $opcion->nombre }}»?"
                                          action="{{ route('comercio.opciones.destroy', $opcion->id_opcion) }}">
                                        @csrf
                                        <button class="text-red-600">Quitar</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach

                        {{-- Nueva opción --}}
                        <form data-fetch action="{{ route('comercio.extras.opciones.store', $grupo->id_grupo) }}"
                              class="flex flex-wrap items-center gap-3 bg-gray-50 px-3 py-2 dark:bg-gray-900/40">
                            @csrf
                            <input type="text" name="nombre" maxlength="120" placeholder="Nueva opción, por ejemplo Queso extra" aria-label="Nombre de la nueva opción"
                                   class="{{ $campo }} min-w-40 flex-1">
                            <label class="flex items-center gap-1 text-xs text-gray-500">
                                <span class="whitespace-nowrap">+ L</span>
                                <input type="number" name="precio_adicional" min="0" step="0.01" placeholder="0.00" aria-label="Precio extra de la nueva opción"
                                       class="{{ $campo }} w-24">
                            </label>
                            <button class="rounded-lg bg-[#459361] px-4 py-2 text-sm font-semibold text-white">Agregar</button>
                        </form>
                    </div>

                    @if ($grupo->opciones->where('esta_disponible', true)->isEmpty())
                        <p class="text-xs text-amber-700">Este grupo no tiene opciones disponibles, así que el cliente no lo verá.</p>
                    @endif
                </div>
            @empty
                <div class="{{ $tarjeta }} text-center text-sm text-gray-500">
                    Este producto todavía no tiene extras. Crea el primer grupo con el formulario.
                </div>
            @endforelse
        </div>

        {{-- Nuevo grupo --}}
        <form data-fetch action="{{ route('comercio.menu.extras.store', $item->id_comercio_producto) }}" x-data="{ tipo: 'unica' }"
              class="{{ $tarjeta }} h-fit space-y-4 xl:sticky xl:top-24">
            @csrf
            <h2 class="font-semibold text-gray-800 dark:text-white">Nuevo grupo</h2>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre</label>
                <input type="text" name="nombre" maxlength="120" placeholder="Término de la carne" class="{{ $campo }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">El cliente elige</label>
                <select name="tipo" x-model="tipo" class="{{ $campo }}">
                    <option value="unica">Una sola opción (por ejemplo, el término)</option>
                    <option value="multiple">Varias opciones (por ejemplo, ingredientes extra)</option>
                </select>
            </div>
            <div x-show="tipo === 'multiple'" x-cloak>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Máximo de opciones</label>
                <input type="number" name="max_opciones" min="1" max="20" placeholder="Sin límite" class="{{ $campo }}">
            </div>
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="obligatorio" value="1" class="size-4 rounded">
                Obligatorio (el cliente tiene que elegir)
            </label>
            <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Crear grupo</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
