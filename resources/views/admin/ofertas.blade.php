@extends('layouts.panel')

@section('titulo', 'PideYa - Ofertas y cupones')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white';
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
    // $o = 'a' para ofertas, 'o' para cupones
    $estado = function ($activa, $inicio, $fin, $o = 'a', $agotado = false) {
        return match (true) {
            !$activa           => ['Pausad' . $o, 'bg-gray-100 text-gray-600'],
            $agotado           => ['Agotado', 'bg-orange-100 text-orange-700'],
            now()->lt($inicio) => ['Programad' . $o, 'bg-blue-100 text-blue-800'],
            now()->gt($fin)    => ['Vencid' . $o, 'bg-red-100 text-red-700'],
            default            => ['Activ' . $o, 'bg-green-100 text-green-800'],
        };
    };
@endphp

@section('contenido')
<div class="space-y-8">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Ofertas y cupones de PideYa</h1>
        <p class="mt-1 text-sm text-gray-500">
            Las ofertas de PideYa valen en todos los comercios. Sin código se aplican solas; con código, el cliente lo escribe en el checkout.
            Los cupones se suman encima de la oferta y tienen límite de usos.
        </p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    {{-- Ofertas de la plataforma --}}
    <section class="grid gap-5 xl:grid-cols-[1fr_22rem]">
        <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                    <tr>
                        <th class="px-4 py-3">Oferta</th>
                        <th class="px-4 py-3">Código</th>
                        <th class="px-4 py-3">Descuento</th>
                        <th class="px-4 py-3">Vigencia</th>
                        <th class="px-4 py-3">Usos</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ofertas as $oferta)
                        @php [$texto, $color] = $estado($oferta->activa, $oferta->fecha_inicio, $oferta->fecha_fin); @endphp
                        <tr class="border-t border-gray-100 dark:border-gray-700">
                            <td class="px-4 py-3">
                                <p class="font-semibold">{{ $oferta->nombre }}</p>
                                <p class="text-xs text-gray-500">Mín. L {{ number_format($oferta->monto_minimo, 2) }}</p>
                            </td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $oferta->codigo_cupon ?? 'Automática' }}</td>
                            <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $oferta->etiqueta() }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $oferta->fecha_inicio->format('d/m/Y') }} – {{ $oferta->fecha_fin->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">{{ $oferta->ofertas_aplicadas_count }}</td>
                            <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $color }}">{{ $texto }}</span></td>
                            <td class="px-4 py-3">
                                <div class="flex gap-3 font-semibold">
                                    <form data-fetch data-metodo="PATCH" action="{{ route('admin.ofertas.alternar', $oferta) }}">
                                        @csrf
                                        <button class="{{ $oferta->activa ? 'text-orange-600' : 'text-[#459361]' }}">{{ $oferta->activa ? 'Pausar' : 'Reactivar' }}</button>
                                    </form>
                                    <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar la oferta {{ $oferta->nombre }}?" action="{{ route('admin.ofertas.destroy', $oferta) }}">
                                        @csrf
                                        <button class="text-red-600">Eliminar</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Todavía no hay ofertas de PideYa.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <form data-fetch action="{{ route('admin.ofertas.store') }}" x-data="{ tipo: 'porcentaje' }" class="{{ $tarjeta }} h-fit space-y-3">
            @csrf
            <h2 class="font-semibold text-gray-800 dark:text-white">Nueva oferta de PideYa</h2>
            <input type="text" name="nombre" maxlength="100" placeholder="Nombre, por ejemplo Fin de semana 15%" class="{{ $campo }}">
            <textarea name="descripcion" rows="2" maxlength="500" placeholder="Descripción (opcional)" class="{{ $campo }}"></textarea>
            <div>
                <input type="text" name="codigo_cupon" maxlength="50" placeholder="Código (opcional), por ejemplo FINDE15" class="{{ $campo }} uppercase placeholder:normal-case">
                <p class="mt-1 text-xs text-gray-500">Déjalo vacío para que se aplique sola.</p>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <select name="tipo_descuento" x-model="tipo" class="{{ $campo }}">
                    <option value="porcentaje">Porcentaje (%)</option>
                    <option value="monto">Monto (L)</option>
                </select>
                <input type="number" name="descuento" min="0.01" step="0.01" :placeholder="tipo === 'porcentaje' ? '15' : '50.00'" class="{{ $campo }}">
            </div>
            <div class="grid grid-cols-2 gap-3">
                <label class="text-xs text-gray-500">Inicia
                    <input type="date" name="fecha_inicio" value="{{ today()->toDateString() }}" class="{{ $campo }} mt-0.5">
                </label>
                <label class="text-xs text-gray-500">Termina
                    <input type="date" name="fecha_fin" value="{{ today()->addMonth()->toDateString() }}" class="{{ $campo }} mt-0.5">
                </label>
            </div>
            <input type="number" name="monto_minimo" min="0" step="0.01" placeholder="Compra mínima en L (opcional)" class="{{ $campo }}">
            <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Crear oferta</button>
        </form>
    </section>

    {{-- Cupones --}}
    <section class="space-y-3">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Cupones</h2>
        <div class="grid gap-5 xl:grid-cols-[1fr_22rem]">
            <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                    <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                        <tr>
                            <th class="px-4 py-3">Código</th>
                            <th class="px-4 py-3">Descuento</th>
                            <th class="px-4 py-3">Mínimo</th>
                            <th class="px-4 py-3">Usos</th>
                            <th class="px-4 py-3">Vigencia</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($cupones as $cupon)
                            @php
                                $agotado = $cupon->limite_usos !== null && $cupon->usos_actuales >= $cupon->limite_usos;
                                [$texto, $color] = $estado($cupon->activo, $cupon->fecha_inicio, $cupon->fecha_fin, 'o', $agotado);
                            @endphp
                            <tr class="border-t border-gray-100 dark:border-gray-700">
                                <td class="px-4 py-3">
                                    <p class="font-mono font-semibold">{{ $cupon->codigo }}</p>
                                    @if ($cupon->descripcion) <p class="text-xs text-gray-500">{{ $cupon->descripcion }}</p> @endif
                                </td>
                                <td class="px-4 py-3 font-semibold whitespace-nowrap">{{ $cupon->etiqueta() }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">L {{ number_format($cupon->monto_minimo, 2) }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $cupon->usos_actuales }} / {{ $cupon->limite_usos ?? '∞' }}</td>
                                <td class="px-4 py-3 whitespace-nowrap">{{ $cupon->fecha_inicio->format('d/m/Y') }} – {{ $cupon->fecha_fin->format('d/m/Y') }}</td>
                                <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $color }}">{{ $texto }}</span></td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-3 font-semibold">
                                        <form data-fetch data-metodo="PATCH" action="{{ route('admin.cupones.alternar', $cupon) }}">
                                            @csrf
                                            <button class="{{ $cupon->activo ? 'text-orange-600' : 'text-[#459361]' }}">{{ $cupon->activo ? 'Pausar' : 'Reactivar' }}</button>
                                        </form>
                                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar el cupón {{ $cupon->codigo }}?" action="{{ route('admin.cupones.destroy', $cupon) }}">
                                            @csrf
                                            <button class="text-red-600">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-8 text-center text-gray-500">Todavía no hay cupones.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <form data-fetch action="{{ route('admin.cupones.store') }}" x-data="{ tipo: 'monto' }" class="{{ $tarjeta }} h-fit space-y-3">
                @csrf
                <h3 class="font-semibold text-gray-800 dark:text-white">Nuevo cupón</h3>
                <input type="text" name="codigo" maxlength="50" placeholder="Código, por ejemplo NAVIDAD50" class="{{ $campo }} uppercase placeholder:normal-case">
                <input type="text" name="descripcion" maxlength="255" placeholder="Descripción (opcional)" class="{{ $campo }}">
                <div class="grid grid-cols-2 gap-3">
                    <select name="tipo_descuento" x-model="tipo" class="{{ $campo }}">
                        <option value="monto">Monto (L)</option>
                        <option value="porcentaje">Porcentaje (%)</option>
                    </select>
                    <input type="number" name="valor" min="0.01" step="0.01" :placeholder="tipo === 'porcentaje' ? '10' : '50.00'" class="{{ $campo }}">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input type="number" name="monto_minimo" min="0" step="0.01" placeholder="Mínimo (L)" class="{{ $campo }}">
                    <input type="number" name="limite_usos" min="1" placeholder="Usos (∞)" class="{{ $campo }}">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <label class="text-xs text-gray-500">Inicia
                        <input type="date" name="fecha_inicio" value="{{ today()->toDateString() }}" class="{{ $campo }} mt-0.5">
                    </label>
                    <label class="text-xs text-gray-500">Termina
                        <input type="date" name="fecha_fin" value="{{ today()->addMonth()->toDateString() }}" class="{{ $campo }} mt-0.5">
                    </label>
                </div>
                <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Crear cupón</button>
            </form>
        </div>
    </section>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
