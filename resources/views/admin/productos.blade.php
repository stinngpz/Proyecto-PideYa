@extends('layouts.panel')

@section('titulo', 'PideYa - Productos del catálogo')

@php
    $campo = 'rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Productos del catálogo</h1>
        <p class="mt-1 text-sm text-gray-500">
            Catálogo general: los comercios eligen de aquí lo que venden y le ponen su precio.
        </p>
    </div>

    <details class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer font-semibold text-[#459361]">+ Nuevo producto</summary>
        <form data-fetch action="{{ route('admin.productos.store') }}" class="mt-4 grid gap-3 md:grid-cols-2">
            @csrf
            <input type="text" name="nombre" maxlength="120" required placeholder="Nombre (ej. Refresco 600 ml)" class="{{ $campo }}">
            <select name="id_categoria" required class="{{ $campo }}">
                <option value="">Categoría</option>
                @foreach ($departamentos as $departamento)
                    <optgroup label="{{ $departamento->nombre }}">
                        @foreach ($departamento->categorias as $categoria)
                            <option value="{{ $categoria->id_categoria }}">{{ $categoria->nombre }}</option>
                        @endforeach
                    </optgroup>
                @endforeach
            </select>
            <textarea name="descripcion" rows="2" maxlength="500" placeholder="Descripción (opcional)" class="{{ $campo }} md:col-span-2"></textarea>
            <label class="text-sm text-gray-600 dark:text-gray-300">
                Foto general (opcional, JPG/PNG/WEBP hasta 2 MB)
                <input type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-sm">
            </label>
            <div class="flex items-end justify-end">
                <button class="rounded-lg bg-[#459361] px-5 py-2 text-sm font-semibold text-white">Agregar al catálogo</button>
            </div>
        </form>
    </details>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <form method="GET" class="flex flex-wrap gap-3">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar producto" class="{{ $campo }}">
        <select name="categoria" class="{{ $campo }}">
            <option value="">Todas las categorías</option>
            @foreach ($departamentos as $departamento)
                <optgroup label="{{ $departamento->nombre }}">
                    @foreach ($departamento->categorias as $categoria)
                        <option value="{{ $categoria->id_categoria }}" @selected(request('categoria') == $categoria->id_categoria)>{{ $categoria->nombre }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
        <select name="estado" class="{{ $campo }}">
            <option value="">Visibles y ocultos</option>
            <option value="visibles" @selected(request('estado') === 'visibles')>Solo visibles</option>
            <option value="ocultos" @selected(request('estado') === 'ocultos')>Solo ocultos</option>
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Producto</th>
                    <th class="px-4 py-3">Categoría</th>
                    <th class="px-4 py-3">Comercios</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($productos as $producto)
                    @php $f = 'producto-' . $producto->id_producto; @endphp
                    <tr class="border-t border-gray-100 align-top dark:border-gray-700">
                        <td class="px-4 py-3">
                            <input type="text" name="nombre" form="{{ $f }}" value="{{ $producto->nombre }}" maxlength="120" required
                                   class="w-full min-w-48 rounded-lg border border-transparent px-2 py-1 font-medium hover:border-gray-300 focus:border-gray-300 dark:bg-transparent">
                            <textarea name="descripcion" form="{{ $f }}" rows="1" maxlength="500" placeholder="Sin descripción"
                                      class="mt-1 w-full rounded-lg border border-transparent px-2 py-1 text-xs text-gray-500 hover:border-gray-300 focus:border-gray-300 dark:bg-transparent">{{ $producto->descripcion }}</textarea>
                        </td>
                        <td class="px-4 py-3">
                            <select name="id_categoria" form="{{ $f }}" class="{{ $campo }} py-1">
                                @foreach ($departamentos as $departamento)
                                    <optgroup label="{{ $departamento->nombre }}">
                                        @foreach ($departamento->categorias as $categoria)
                                            <option value="{{ $categoria->id_categoria }}" @selected($producto->id_categoria == $categoria->id_categoria)>{{ $categoria->nombre }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-3">{{ $producto->comercios_productos_count }}</td>
                        <td class="px-4 py-3">
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $producto->activo ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-600' }}">
                                {{ $producto->activo ? 'Visible' : 'Oculto' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-3 font-semibold">
                                <form id="{{ $f }}" data-fetch data-metodo="PUT" action="{{ route('admin.productos.update', $producto) }}">
                                    @csrf
                                    <button class="text-[#459361]">Guardar</button>
                                </form>
                                <form data-fetch data-metodo="PATCH" action="{{ route('admin.productos.alternar', $producto) }}"
                                      @if ($producto->activo) data-confirmar="¿Ocultar {{ $producto->nombre }}? Dejará de verse en todos los menús." @endif>
                                    @csrf
                                    <button class="{{ $producto->activo ? 'text-orange-600' : 'text-[#459361]' }}">{{ $producto->activo ? 'Ocultar' : 'Mostrar' }}</button>
                                </form>
                                @if ($producto->comercios_productos_count === 0)
                                    <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar {{ $producto->nombre }}?"
                                          action="{{ route('admin.productos.destroy', $producto) }}">
                                        @csrf
                                        <button class="text-red-600">Eliminar</button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-10 text-center text-gray-500">No hay productos. Los comercios los agregan desde su menú.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($productos->hasPages())
        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
            <span>Página {{ $productos->currentPage() }} de {{ $productos->lastPage() }}</span>
            <div class="flex gap-4 font-semibold text-[#459361]">
                @if ($productos->previousPageUrl()) <a href="{{ $productos->previousPageUrl() }}">Anterior</a> @endif
                @if ($productos->nextPageUrl()) <a href="{{ $productos->nextPageUrl() }}">Siguiente</a> @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
