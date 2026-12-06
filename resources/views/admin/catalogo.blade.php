@extends('layouts.panel')

@section('titulo', 'PideYa - Departamentos y categorías')

@php
    $campo = 'rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white';
    $enLinea = 'rounded-lg border border-transparent px-2 py-1 hover:border-gray-300 focus:border-gray-300 dark:bg-transparent dark:text-white';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Departamentos y categorías</h1>
        <p class="mt-1 text-sm text-gray-500">
            Organizan el catálogo global de productos. Los comercios eligen una categoría al agregar un producto a su menú.
        </p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <form data-fetch action="{{ route('admin.departamentos.store') }}"
          class="flex flex-wrap items-end gap-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nuevo departamento</label>
            <input type="text" name="nombre" maxlength="120" required placeholder="Ferretería" class="{{ $campo }}">
        </div>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Agregar departamento</button>
    </form>

    <div class="grid gap-5 xl:grid-cols-2">
        @forelse ($departamentos as $departamento)
            @php $fd = 'departamento-' . $departamento->id_departamento; @endphp
            <div class="space-y-3 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
                <div class="flex items-center gap-3">
                    <input type="text" name="nombre" form="{{ $fd }}" value="{{ $departamento->nombre }}" maxlength="120" required
                           class="{{ $enLinea }} min-w-0 flex-1 text-lg font-semibold text-gray-800">
                    <label class="flex items-center gap-1 text-xs text-gray-500">
                        <input type="hidden" name="activo" value="0" form="{{ $fd }}">
                        <input type="checkbox" name="activo" value="1" form="{{ $fd }}" @checked($departamento->activo)> Activo
                    </label>
                    <form id="{{ $fd }}" data-fetch data-metodo="PUT" action="{{ route('admin.departamentos.update', $departamento) }}">
                        @csrf
                        <button class="text-sm font-semibold text-[#459361]">Guardar</button>
                    </form>
                    @if ($departamento->categorias->isEmpty())
                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar el departamento {{ $departamento->nombre }}?"
                              action="{{ route('admin.departamentos.destroy', $departamento) }}">
                            @csrf
                            <button class="text-sm font-semibold text-red-600">Eliminar</button>
                        </form>
                    @endif
                </div>

                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($departamento->categorias as $categoria)
                        @php $fc = 'categoria-' . $categoria->id_categoria; @endphp
                        <div class="flex items-center gap-3 py-1.5">
                            <input type="hidden" name="id_departamento" value="{{ $departamento->id_departamento }}" form="{{ $fc }}">
                            <input type="text" name="nombre" form="{{ $fc }}" value="{{ $categoria->nombre }}" maxlength="120" required
                                   class="{{ $enLinea }} min-w-0 flex-1 text-sm text-gray-700">
                            <span class="shrink-0 text-xs text-gray-500">{{ $categoria->productos_count }} prod.</span>
                            <form id="{{ $fc }}" data-fetch data-metodo="PUT" action="{{ route('admin.categorias.update', $categoria) }}">
                                @csrf
                                <button class="text-sm font-semibold text-[#459361]">Guardar</button>
                            </form>
                            @if ($categoria->productos_count === 0)
                                <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar la categoría {{ $categoria->nombre }}?"
                                      action="{{ route('admin.categorias.destroy', $categoria) }}">
                                    @csrf
                                    <button class="text-sm font-semibold text-red-600">Eliminar</button>
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>

                <form data-fetch action="{{ route('admin.categorias.store') }}" class="flex gap-2 border-t border-gray-100 pt-3 dark:border-gray-700">
                    @csrf
                    <input type="hidden" name="id_departamento" value="{{ $departamento->id_departamento }}">
                    <input type="text" name="nombre" maxlength="120" required placeholder="Nueva categoría" class="{{ $campo }} min-w-0 flex-1">
                    <button class="rounded-lg bg-[#F0E7E2] px-3 py-2 text-sm font-semibold text-[#022c22]">Agregar</button>
                </form>
            </div>
        @empty
            <p class="text-sm text-gray-500">No hay departamentos. Corre el seeder <code>CatalogoSeeder</code> o agrega el primero.</p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
