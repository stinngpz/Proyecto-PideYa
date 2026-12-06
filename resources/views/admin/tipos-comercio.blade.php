@extends('layouts.panel')

@section('titulo', 'PideYa - Tipos de comercio')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white';
    $totalComercios = $tipos->sum('comercios_count');
    $masPopular = $tipos->sortByDesc('comercios_count')->first();
@endphp

@section('contenido')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Tipos de comercio</h1>
        <p class="mt-1 text-sm text-gray-500">
            Son las categorías con las que el cliente filtra los negocios en la página de inicio.
        </p>
    </div>

    {{-- Resumen --}}
    <div class="grid gap-4 sm:grid-cols-3">
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Tipos registrados</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $tipos->count() }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Comercios clasificados</p>
            <p class="mt-1 text-3xl font-bold text-gray-800 dark:text-white">{{ $totalComercios }}</p>
        </div>
        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="text-sm text-gray-500">Tipo con más comercios</p>
            <p class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">
                @if ($masPopular && $masPopular->comercios_count > 0)
                    {{ $masPopular->nombre }}
                @else
                    —
                @endif
            </p>
        </div>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    {{-- Nuevo tipo --}}
    <form data-fetch action="{{ route('admin.tipos.store') }}"
          class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @csrf
        <h2 class="font-semibold text-gray-800 dark:text-white">Nuevo tipo</h2>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre</label>
            <input type="text" name="nombre" maxlength="80" required placeholder="Ferreterías" class="{{ $campo }}">
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Grupo</label>
                <select name="grupo" required class="{{ $campo }}">
                    @foreach ($grupos as $clave => $nombre)
                        <option value="{{ $clave }}" @selected($clave === 'tienda')>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Ícono</label>
                <select name="icono" required class="{{ $campo }}">
                    @foreach ($iconos as $clave => $nombre)
                        <option value="{{ $clave }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Agregar tipo</button>
    </form>

    {{-- Tarjetas --}}
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($tipos as $tipo)
            @php $f = 'editar-' . $tipo->id_tipo_comercio; @endphp
            <div class="flex flex-col gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-4">
                    <span class="flex size-14 shrink-0 items-center justify-center rounded-2xl bg-[#022c22] text-2xl font-bold text-white">{{ $tipo->inicial }}</span>
                    <div class="min-w-0 flex-1">
                        <input type="text" name="nombre" form="{{ $f }}" value="{{ $tipo->nombre }}" maxlength="80" required
                               class="w-full rounded-lg border border-transparent px-2 py-1 text-lg font-semibold text-gray-800 hover:border-gray-300 focus:border-gray-300 dark:bg-transparent dark:text-white">
                        <select name="icono" form="{{ $f }}"
                                class="mt-1 rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-900 dark:text-white">
                            @foreach ($iconos as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($tipo->icono === $clave)>Ícono: {{ $nombre }}</option>
                            @endforeach
                        </select>
                        <select name="grupo" form="{{ $f }}"
                                class="mt-1 rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-900 dark:text-white">
                            @foreach ($grupos as $clave => $nombre)
                                <option value="{{ $clave }}" @selected($tipo->grupo === $clave)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2 text-center text-sm">
                    <div class="rounded-lg bg-gray-50 py-2 dark:bg-gray-900">
                        <p class="text-xl font-bold text-gray-800 dark:text-white">{{ $tipo->comercios_count }}</p>
                        <p class="text-xs text-gray-500">Comercios</p>
                    </div>
                    <div class="rounded-lg bg-green-50 py-2 dark:bg-green-900/20">
                        <p class="text-xl font-bold text-green-700">{{ $tipo->aprobados_count }}</p>
                        <p class="text-xs text-gray-500">Aprobados</p>
                    </div>
                    <div class="rounded-lg bg-amber-50 py-2 dark:bg-amber-900/20">
                        <p class="text-xl font-bold text-amber-700">{{ $tipo->pendientes_count }}</p>
                        <p class="text-xs text-gray-500">Pendientes</p>
                    </div>
                </div>

                <div class="mt-auto flex items-center gap-4 border-t border-gray-100 pt-3 text-sm font-semibold dark:border-gray-700">
                    @if ($tipo->comercios_count > 0)
                        <a href="{{ route('admin.comercios', ['tipo' => $tipo->id_tipo_comercio]) }}" class="text-gray-700 hover:underline dark:text-gray-300">Ver comercios</a>
                    @endif
                    <form id="{{ $f }}" data-fetch data-metodo="PUT" action="{{ route('admin.tipos.update', $tipo) }}" class="ms-auto">
                        @csrf
                        <button class="text-[#459361]">Guardar</button>
                    </form>
                    @if ($tipo->comercios_count === 0)
                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar el tipo {{ $tipo->nombre }}?"
                              action="{{ route('admin.tipos.destroy', $tipo) }}">
                            @csrf
                            <button class="text-red-600">Eliminar</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="text-sm text-gray-500">No hay tipos de comercio.</p>
        @endforelse
    </div>

    {{-- Categorías de comida de los restaurantes --}}
    <div class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div>
            <h2 class="font-semibold text-gray-800 dark:text-white">Categorías de restaurantes</h2>
            <p class="mt-1 text-sm text-gray-500">
                Los restaurantes eligen varias al registrarse y el cliente las usa para filtrar (Hamburguesas, Pizza, Café...).
            </p>
        </div>

        <form data-fetch action="{{ route('admin.especialidades.store') }}" class="flex flex-wrap gap-3">
            @csrf
            <input type="text" name="nombre" maxlength="80" required placeholder="Comida mexicana" class="{{ $campo }} sm:max-w-xs">
            <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Agregar categoría</button>
        </form>

        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($especialidades as $especialidad)
                @php $fe = 'especialidad-' . $especialidad->id_especialidad; @endphp
                <div class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-2 dark:border-gray-700">
                    <input type="text" name="nombre" form="{{ $fe }}" value="{{ $especialidad->nombre }}" maxlength="80" required
                           class="min-w-0 flex-1 rounded-lg border border-transparent px-2 py-1 text-sm font-medium text-gray-800 hover:border-gray-300 focus:border-gray-300 dark:bg-transparent dark:text-white">
                    <span class="shrink-0 text-xs text-gray-500">{{ $especialidad->comercios_count }} rest.</span>
                    <form id="{{ $fe }}" data-fetch data-metodo="PUT" action="{{ route('admin.especialidades.update', $especialidad) }}">
                        @csrf
                        <button class="text-sm font-semibold text-[#459361]">Guardar</button>
                    </form>
                    @if ($especialidad->comercios_count === 0)
                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar la categoría {{ $especialidad->nombre }}?"
                              action="{{ route('admin.especialidades.destroy', $especialidad) }}">
                            @csrf
                            <button class="text-sm font-semibold text-red-600">Eliminar</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
