@extends('layouts.panel')

@section('titulo', 'PideYa - Facturación SAR')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white';
@endphp

@section('contenido')
<div class="space-y-8">
    <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Facturación SAR</h1>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    {{-- ===== CAI ===== --}}
    <section class="space-y-4">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white">CAI autorizados</h2>

        <form data-fetch action="{{ route('admin.cai.store') }}"
              class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-2 lg:grid-cols-4 dark:border-gray-700 dark:bg-gray-800">
            @csrf
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Comercio</label>
                <select name="id_comercio" required class="{{ $campo }}">
                    @foreach ($comercios as $comercio)
                        <option value="{{ $comercio->id_comercio }}">{{ $comercio->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Número de CAI</label>
                <input type="text" name="numero_cai" maxlength="40" required placeholder="A1B2C3-D4E5F6-A7B8C9-D0E1F2-A3B4C5-D6"
                       class="{{ $campo }} font-mono uppercase">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Fecha límite de emisión</label>
                <input type="date" name="fecha_limite_emision" required min="{{ now()->addDay()->toDateString() }}" class="{{ $campo }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Establecimiento</label>
                <input type="text" name="establecimiento" value="000" maxlength="3" inputmode="numeric" required class="{{ $campo }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Punto de emisión</label>
                <input type="text" name="punto_emision" value="001" maxlength="3" inputmode="numeric" required class="{{ $campo }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Rango inicial</label>
                <input type="number" name="rango_inicial" value="1" min="1" required class="{{ $campo }}">
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Rango final</label>
                <input type="number" name="rango_final" min="2" required placeholder="500" class="{{ $campo }}">
            </div>
            <div class="sm:col-span-2 lg:col-span-4">
                <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Registrar CAI</button>
            </div>
        </form>

        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3">Comercio</th>
                        <th class="px-4 py-3">CAI</th>
                        <th class="px-4 py-3">Rango autorizado</th>
                        <th class="px-4 py-3">Siguiente</th>
                        <th class="px-4 py-3">Quedan</th>
                        <th class="px-4 py-3">Vence</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($cais as $cai)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-3 font-semibold">{{ $cai->comercio?->nombre }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $cai->numero_cai }}</td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">
                                {{ $cai->formatear($cai->rango_inicial) }}<br>{{ $cai->formatear($cai->rango_final) }}
                            </td>
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">{{ $cai->formatear($cai->siguienteNumero()) }}</td>
                            <td class="px-4 py-3">{{ $cai->restantes() }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $cai->fecha_limite_emision->format('d/m/Y') }}</td>
                            <td class="px-4 py-3">
                                @if ($cai->disponible())
                                    <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Vigente</span>
                                @elseif (!$cai->activo)
                                    <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold dark:bg-gray-700">Inactivo</span>
                                @else
                                    <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700">Vencido o agotado</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-3 font-semibold">
                                    <form data-fetch data-metodo="PATCH" action="{{ route('admin.cai.alternar', $cai) }}">
                                        @csrf
                                        <button class="text-[#459361]">{{ $cai->activo ? 'Desactivar' : 'Activar' }}</button>
                                    </form>
                                    @if ($cai->facturas_count === 0)
                                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar este CAI?"
                                              action="{{ route('admin.cai.destroy', $cai) }}">
                                            @csrf
                                            <button class="text-red-600">Eliminar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">No hay CAI registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- ===== Pedidos por facturar ===== --}}
    @if ($pendientes->isNotEmpty())
        <section class="space-y-4">
            <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Pedidos entregados sin factura</h2>
            <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                    <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-800">
                        <tr>
                            <th class="px-4 py-3">Pedido</th>
                            <th class="px-4 py-3">Comercio</th>
                            <th class="px-4 py-3">Total</th>
                            <th class="px-4 py-3">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pendientes as $pedido)
                            <tr class="border-t border-gray-200 dark:border-gray-700">
                                <td class="px-4 py-3">#{{ $pedido->id_pedido }}</td>
                                <td class="px-4 py-3">{{ $pedido->comercio?->nombre }}</td>
                                <td class="px-4 py-3">L {{ number_format((float) $pedido->total, 2) }}</td>
                                <td class="px-4 py-3">
                                    <form data-fetch action="{{ route('admin.facturas.store', $pedido) }}">
                                        @csrf
                                        <button class="font-semibold text-[#459361]">Emitir factura</button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    {{-- ===== Facturas emitidas ===== --}}
    <section class="space-y-4">
        <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Facturas</h2>
        <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
                <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-800">
                    <tr>
                        <th class="px-4 py-3">Número</th>
                        <th class="px-4 py-3">Fecha</th>
                        <th class="px-4 py-3">Comercio</th>
                        <th class="px-4 py-3">Cliente</th>
                        <th class="px-4 py-3">ISV 15%</th>
                        <th class="px-4 py-3">Total</th>
                        <th class="px-4 py-3">Estado</th>
                        <th class="px-4 py-3">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($facturas as $factura)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="px-4 py-3 font-mono text-xs whitespace-nowrap">{{ $factura->numeroFormateado() }}</td>
                            <td class="px-4 py-3 whitespace-nowrap">{{ $factura->fecha_emision->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3">{{ $factura->pedido?->comercio?->nombre }}</td>
                            <td class="px-4 py-3">{{ $factura->nombre_cliente }}</td>
                            <td class="px-4 py-3">L {{ number_format((float) $factura->isv_15, 2) }}</td>
                            <td class="px-4 py-3 font-semibold">L {{ number_format((float) $factura->total, 2) }}</td>
                            <td class="px-4 py-3">{{ ucfirst($factura->estado) }}</td>
                            <td class="px-4 py-3">
                                <div class="flex gap-3 font-semibold">
                                    <a href="{{ route('admin.facturas.show', $factura) }}" target="_blank" class="text-[#459361]">Ver</a>
                                    @if ($factura->estado === 'emitida')
                                        <form data-fetch data-metodo="PATCH" data-confirmar="¿Anular la factura {{ $factura->numeroFormateado() }}?"
                                              action="{{ route('admin.facturas.anular', $factura) }}">
                                            @csrf
                                            <button class="text-red-600">Anular</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-6 text-center text-gray-500">Todavía no hay facturas emitidas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
            <span>Página {{ $facturas->currentPage() }} de {{ $facturas->lastPage() }}</span>
            <div class="flex gap-4">
                @if ($facturas->previousPageUrl())
                    <a href="{{ $facturas->previousPageUrl() }}" class="font-semibold text-[#459361]">Anterior</a>
                @endif
                @if ($facturas->nextPageUrl())
                    <a href="{{ $facturas->nextPageUrl() }}" class="font-semibold text-[#459361]">Siguiente</a>
                @endif
            </div>
        </div>
    </section>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
