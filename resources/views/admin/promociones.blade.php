@extends('layouts.panel')

@section('titulo', 'PideYa - Promociones')

@use('Illuminate\Support\Carbon')

@section('contenido')
<div class="space-y-5">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Promociones de los comercios</h1>
        <p class="mt-1 text-sm text-gray-500">Las crea cada comercio. Aquí puedes pausar las que tengan precios falsos o incumplan las políticas. Las de PideYa están en <a href="{{ route('admin.ofertas.index') }}" class="font-semibold text-[#459361] hover:underline">Ofertas y cupones</a>.</p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <form method="GET" class="flex flex-wrap gap-3">
        <input type="text" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar promoción"
               class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
        <select name="estado" class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
            <option value="">Todas</option>
            <option value="activas" @selected(request('estado') === 'activas')>Activas</option>
            <option value="pausadas" @selected(request('estado') === 'pausadas')>Pausadas</option>
            <option value="vencidas" @selected(request('estado') === 'vencidas')>Vencidas</option>
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Promoción</th>
                    <th class="px-4 py-3">Comercio</th>
                    <th class="px-4 py-3">Descuento</th>
                    <th class="px-4 py-3">Vigencia</th>
                    <th class="px-4 py-3">Estado</th>
                    <th class="px-4 py-3">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ofertas as $oferta)
                    @php
                        $inicio = Carbon::parse($oferta->fecha_inicio);
                        $fin = Carbon::parse($oferta->fecha_fin);
                        [$estado, $color] = match (true) {
                            !$oferta->activa    => ['Pausada', 'bg-gray-100 text-gray-600'],
                            now()->lt($inicio)  => ['Programada', 'bg-blue-100 text-blue-800'],
                            now()->gt($fin)     => ['Vencida', 'bg-red-100 text-red-700'],
                            default             => ['Activa', 'bg-green-100 text-green-800'],
                        };
                    @endphp
                    <tr class="border-t border-gray-100 dark:border-gray-700">
                        <td class="px-4 py-3">
                            <p class="font-semibold">{{ $oferta->nombre }}</p>
                            <p class="text-xs text-gray-500">{{ $oferta->ofertaProductos->map(fn ($i) => $i->comercioProducto?->producto?->nombre)->filter()->join(', ') }}</p>
                        </td>
                        <td class="px-4 py-3">{{ $oferta->comercio?->nombre ?? 'PideYa' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap font-semibold">
                            {{ $oferta->tipo_descuento === 'porcentaje' ? number_format($oferta->descuento, 0) . ' %' : 'L ' . number_format($oferta->descuento, 2) }}
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $inicio->format('d/m/Y') }} – {{ $fin->format('d/m/Y') }}</td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $color }}">{{ $estado }}</span></td>
                        <td class="px-4 py-3">
                            <form data-fetch data-metodo="PATCH" action="{{ route('admin.promociones.alternar', $oferta) }}"
                                  @if ($oferta->activa) data-confirmar="¿Pausar la promoción {{ $oferta->nombre }}?" @endif>
                                @csrf
                                <button class="font-semibold {{ $oferta->activa ? 'text-orange-600' : 'text-[#459361]' }}">{{ $oferta->activa ? 'Pausar' : 'Reactivar' }}</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-4 py-10 text-center text-gray-500">Los comercios todavía no han creado promociones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($ofertas->hasPages())
        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
            <span>Página {{ $ofertas->currentPage() }} de {{ $ofertas->lastPage() }}</span>
            <div class="flex gap-4 font-semibold text-[#459361]">
                @if ($ofertas->previousPageUrl()) <a href="{{ $ofertas->previousPageUrl() }}">Anterior</a> @endif
                @if ($ofertas->nextPageUrl()) <a href="{{ $ofertas->nextPageUrl() }}">Siguiente</a> @endif
            </div>
        </div>
    @endif
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
