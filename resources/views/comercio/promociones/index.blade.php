@extends('layouts.panel')

@section('titulo', 'PideYa - Promociones')

@use('Illuminate\Support\Carbon')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white';
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Promociones</h1>
        <p class="mt-1 text-sm text-gray-500">Descuentos en tus productos para atraer más pedidos.</p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <div class="grid gap-5 xl:grid-cols-[1fr_24rem]">
        <div class="grid h-fit gap-4 md:grid-cols-2">
            @forelse ($promociones as $promo)
                @php
                    $inicio = Carbon::parse($promo->fecha_inicio);
                    $fin = Carbon::parse($promo->fecha_fin);
                    [$estado, $color] = match (true) {
                        !$promo->activa     => ['Pausada', 'bg-gray-100 text-gray-600'],
                        now()->lt($inicio)  => ['Programada', 'bg-blue-100 text-blue-800'],
                        now()->gt($fin)     => ['Vencida', 'bg-red-100 text-red-700'],
                        default             => ['Activa', 'bg-green-100 text-green-800'],
                    };
                @endphp
                <div class="{{ $tarjeta }} flex flex-col gap-3">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-2xl font-bold text-[#459361]">
                                {{ $promo->tipo_descuento === 'porcentaje' ? number_format($promo->descuento, 0) . ' %' : 'L ' . number_format($promo->descuento, 2) }}
                                <span class="text-sm font-medium text-gray-500">de descuento</span>
                            </p>
                            <p class="font-semibold text-gray-800 dark:text-white">{{ $promo->nombre }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2 py-0.5 text-xs font-semibold {{ $color }}">{{ $estado }}</span>
                    </div>

                    @if ($promo->descripcion)
                        <p class="text-sm text-gray-500">{{ $promo->descripcion }}</p>
                    @endif

                    <p class="text-xs text-gray-500">
                        Del {{ $inicio->format('d/m/Y') }} al {{ $fin->format('d/m/Y') }}
                        @if ($promo->monto_minimo > 0) · Compra mínima L {{ number_format($promo->monto_minimo, 2) }} @endif
                    </p>

                    <div class="flex flex-wrap gap-1">
                        @foreach ($promo->ofertaProductos as $incluido)
                            <span class="rounded-full bg-[#F0E7E2] px-2 py-0.5 text-xs text-[#022c22]">{{ $incluido->comercioProducto?->producto?->nombre }}</span>
                        @endforeach
                    </div>

                    <div class="mt-auto flex gap-4 border-t border-gray-100 pt-3 text-sm font-semibold dark:border-gray-700">
                        <form data-fetch data-metodo="PATCH" action="{{ route('comercio.promociones.alternar', $promo->id_oferta) }}">
                            @csrf
                            <button class="{{ $promo->activa ? 'text-orange-600' : 'text-[#459361]' }}">{{ $promo->activa ? 'Pausar' : 'Reanudar' }}</button>
                        </form>
                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar la promoción {{ $promo->nombre }}?"
                              action="{{ route('comercio.promociones.destroy', $promo->id_oferta) }}" class="ms-auto">
                            @csrf
                            <button class="text-red-600">Eliminar</button>
                        </form>
                    </div>
                </div>
            @empty
                <div class="{{ $tarjeta }} text-sm text-gray-500 md:col-span-2">
                    Todavía no tienes promociones. Crea la primera con el formulario.
                </div>
            @endforelse
        </div>

        <form data-fetch action="{{ route('comercio.promociones.store') }}" class="{{ $tarjeta }} h-fit space-y-4">
            @csrf
            <h2 class="font-semibold text-gray-800 dark:text-white">Nueva promoción</h2>

            @if ($productos->isEmpty())
                <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">
                    Primero agrega productos a tu <a href="{{ route('comercio.menu') }}" class="font-semibold underline">menú</a>.
                </p>
            @else
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre</label>
                    <input type="text" name="nombre" maxlength="100" placeholder="2x1 de los martes" class="{{ $campo }}">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Descripción (opcional)</label>
                    <textarea name="descripcion" rows="2" maxlength="500" class="{{ $campo }}"></textarea>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Tipo</label>
                        <select name="tipo_descuento" class="{{ $campo }}">
                            <option value="porcentaje">Porcentaje (%)</option>
                            <option value="monto">Monto (L)</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Descuento</label>
                        <input type="number" name="descuento" min="0" step="0.01" class="{{ $campo }}">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Inicia</label>
                        <input type="date" name="fecha_inicio" value="{{ today()->toDateString() }}" class="{{ $campo }}">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Termina</label>
                        <input type="date" name="fecha_fin" value="{{ today()->addWeek()->toDateString() }}" class="{{ $campo }}">
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-sm font-medium dark:text-gray-300">Compra mínima (L, opcional)</label>
                    <input type="number" name="monto_minimo" min="0" step="0.01" placeholder="0" class="{{ $campo }}">
                </div>
                <div>
                    <p class="mb-1 text-sm font-medium dark:text-gray-300">Productos incluidos</p>
                    <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-gray-200 p-2 dark:border-gray-700">
                        @foreach ($productos as $item)
                            <label class="flex items-center gap-2 rounded px-2 py-1 text-sm hover:bg-gray-50 dark:text-gray-300 dark:hover:bg-gray-700">
                                <input type="checkbox" name="productos[]" value="{{ $item->id_comercio_producto }}">
                                <span class="flex-1">{{ $item->producto?->nombre }}</span>
                                <span class="text-xs text-gray-500">L {{ number_format($item->precio, 2) }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Crear promoción</button>
            @endif
        </form>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
