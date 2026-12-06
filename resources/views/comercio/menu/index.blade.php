@extends('layouts.panel')

@section('titulo', 'PideYa - Menú')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white';
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Menú</h1>
        <p class="mt-1 text-sm text-gray-500">
            {{ $total }} productos · {{ $disponibles }} disponibles. Lo que agregues aquí es lo que el cliente puede pedir.
        </p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <div class="grid gap-5 xl:grid-cols-[1fr_24rem]">
        {{-- Productos del menú, agrupados por categoría --}}
        <div class="space-y-5">
            @forelse ($menu as $categoria => $items)
                <div class="{{ $tarjeta }}">
                    <h2 class="font-semibold text-gray-800 dark:text-white">{{ $categoria }} <span class="text-sm font-normal text-gray-500">({{ $items->count() }})</span></h2>
                    <div class="mt-3 divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($items as $item)
                            @php $f = 'producto-' . $item->id_comercio_producto; @endphp
                            <div class="flex flex-wrap items-center gap-3 py-3 {{ $item->esta_disponible ? '' : 'opacity-60' }}">
                                @if ($item->foto)
                                    <img src="{{ asset('storage/' . $item->foto) }}" alt="" class="size-14 rounded-xl object-cover">
                                @else
                                    <span class="flex size-14 items-center justify-center rounded-xl bg-[#F0E7E2] text-lg font-bold text-[#022c22]">
                                        {{ mb_strtoupper(mb_substr($item->producto?->nombre, 0, 1)) }}
                                    </span>
                                @endif

                                <div class="min-w-40 flex-1">
                                    <p class="font-medium text-gray-800 dark:text-white">{{ $item->producto?->nombre }}</p>
                                    @if (!$item->esta_disponible || ($item->stock !== null && $item->stock <= 0))
                                        <span class="text-xs font-semibold text-red-600">Agotado</span>
                                    @elseif ($item->stock !== null)
                                        <span class="text-xs text-gray-500">Quedan {{ $item->stock }}</span>
                                    @endif
                                </div>

                                <label class="text-xs text-gray-500">
                                    Precio (L)
                                    <input type="number" name="precio" form="{{ $f }}" value="{{ $item->precio }}" min="1" step="0.01"
                                           class="mt-0.5 block w-24 rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-900 dark:text-white">
                                </label>
                                <label class="text-xs text-gray-500">
                                    Stock
                                    <input type="number" name="stock" form="{{ $f }}" value="{{ $item->stock }}" min="0" placeholder="∞"
                                           class="mt-0.5 block w-20 rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-900 dark:text-white">
                                </label>

                                <div class="flex items-center gap-3 text-sm font-semibold">
                                    <form id="{{ $f }}" data-fetch data-metodo="PUT" action="{{ route('comercio.menu.update', $item->id_comercio_producto) }}">
                                        @csrf
                                        <button class="text-[#459361]">Guardar</button>
                                    </form>
                                    <a href="{{ route('comercio.menu.extras.index', $item->id_comercio_producto) }}" class="text-[#022c22] dark:text-white">
                                        Extras{{ $item->grupos_count ? ' (' . $item->grupos_count . ')' : '' }}
                                    </a>
                                    <form data-fetch data-metodo="PATCH" action="{{ route('comercio.menu.disponible', $item->id_comercio_producto) }}">
                                        @csrf
                                        <button class="{{ $item->esta_disponible ? 'text-orange-600' : 'text-[#459361]' }}">
                                            {{ $item->esta_disponible ? 'Agotado' : 'Disponible' }}
                                        </button>
                                    </form>
                                    <form data-fetch data-metodo="DELETE" data-confirmar="¿Quitar {{ $item->producto?->nombre }} de tu menú?"
                                          action="{{ route('comercio.menu.destroy', $item->id_comercio_producto) }}">
                                        @csrf
                                        <button class="text-red-600">Quitar</button>
                                    </form>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="{{ $tarjeta }} text-center text-sm text-gray-500">
                    Tu menú está vacío. Agrega tu primer producto con el formulario.
                </div>
            @endforelse
        </div>

        {{-- Agregar producto --}}
        <form data-fetch action="{{ route('comercio.menu.store') }}" enctype="multipart/form-data"
              x-data="{ modo: @js($catalogo->isEmpty() ? 'nuevo' : 'catalogo') }"
              class="{{ $tarjeta }} h-fit space-y-4 xl:sticky xl:top-24">
            @csrf
            <h2 class="font-semibold text-gray-800 dark:text-white">Agregar producto</h2>
            <input type="hidden" name="modo" :value="modo">

            <div class="grid grid-cols-2 rounded-lg bg-gray-100 p-1 text-sm font-semibold dark:bg-gray-900">
                <button type="button" @click="modo = 'catalogo'" :class="modo === 'catalogo' ? 'bg-white shadow dark:bg-gray-700' : 'text-gray-500'" class="rounded-md py-1.5">Del catálogo</button>
                <button type="button" @click="modo = 'nuevo'" :class="modo === 'nuevo' ? 'bg-white shadow dark:bg-gray-700' : 'text-gray-500'" class="rounded-md py-1.5">Producto nuevo</button>
            </div>

            <div x-show="modo === 'catalogo'">
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Producto</label>
                <select name="id_producto" :disabled="modo !== 'catalogo'" class="{{ $campo }}">
                    <option value="">Elige un producto</option>
                    @foreach ($catalogo as $categoria => $productos)
                        <optgroup label="{{ $categoria }}">
                            @foreach ($productos as $producto)
                                <option value="{{ $producto->id_producto }}">{{ $producto->nombre }}</option>
                            @endforeach
                        </optgroup>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-gray-500">¿No aparece? Usa "Producto nuevo".</p>
            </div>

            <div x-show="modo === 'nuevo'" x-cloak class="space-y-3">
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre</label>
                    <input type="text" name="nombre" maxlength="120" :disabled="modo !== 'nuevo'" placeholder="Hamburguesa clásica" class="{{ $campo }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Categoría</label>
                    <select name="id_categoria" :disabled="modo !== 'nuevo'" class="{{ $campo }}">
                        @foreach ($departamentos as $departamento)
                            <optgroup label="{{ $departamento->nombre }}">
                                @foreach ($departamento->categorias as $categoria)
                                    <option value="{{ $categoria->id_categoria }}">{{ $categoria->nombre }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Descripción</label>
                    <textarea name="descripcion" rows="2" maxlength="500" :disabled="modo !== 'nuevo'" placeholder="Carne de res, queso, lechuga y tomate" class="{{ $campo }}"></textarea>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Precio (L)</label>
                    <input type="number" name="precio" min="1" step="0.01" class="{{ $campo }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Stock</label>
                    <input type="number" name="stock" min="0" placeholder="Sin límite" class="{{ $campo }}">
                </div>
            </div>

            @include('comercio.partials.archivo', [
                'nombre'   => 'foto',
                'etiqueta' => 'Foto (opcional)',
                'ayuda'    => 'JPG, PNG o WEBP, máximo 2 MB.',
                'actual'   => null,
            ])

            <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Agregar al menú</button>
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
