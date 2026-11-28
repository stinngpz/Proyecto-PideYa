@extends('layouts.panel')

@section('titulo', 'PideYa - Pedido #' . $pedido->id_pedido)

@use('App\Helpers\FlujoPedido')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $factura = $pedido->facturas->firstWhere('estado', 'emitida');
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <a href="{{ route('pedidos.index') }}" class="text-sm font-semibold text-[#459361] hover:underline">← Volver a pedidos</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Pedido #{{ $pedido->id_pedido }}</h1>
            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ FlujoPedido::color($pedido->estado?->nombre) }}">{{ $pedido->estado?->nombre }}</span>
        </div>
        <p class="mt-1 text-sm text-gray-500">{{ $pedido->fecha_creacion?->format('d/m/Y h:i a') }} · {{ $pedido->comercio?->nombre }} ({{ $pedido->sucursal?->nombre }})</p>
    </div>

    @if (session('success'))
        <p class="rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800">{{ session('success') }}</p>
    @endif
    @if (session('error'))
        <p class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</p>
    @endif

    <div class="grid gap-5 xl:grid-cols-[1fr_22rem]">
        <div class="{{ $tarjeta }}">
            <h2 class="font-semibold text-gray-800 dark:text-white">Productos</h2>
            <div class="mt-3 divide-y divide-gray-100 dark:divide-gray-700">
                @foreach ($pedido->detalles as $detalle)
                    <div class="flex gap-3 py-3">
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#F0E7E2] text-sm font-bold text-[#022c22]">{{ $detalle->cantidad }}</span>
                        <div class="min-w-0 flex-1">
                            <p class="font-medium text-gray-800 dark:text-white">{{ $detalle->nombre_producto }}</p>
                            @foreach ($detalle->opciones as $opcion)
                                <p class="text-xs text-gray-500">+ {{ $opcion->nombre_opcion }}</p>
                            @endforeach
                        </div>
                        <p class="whitespace-nowrap font-semibold">L {{ number_format($detalle->subtotal_linea, 2) }}</p>
                    </div>
                @endforeach
            </div>
            <dl class="mt-3 space-y-1 border-t border-gray-100 pt-3 text-sm dark:border-gray-700">
                <div class="flex justify-between"><dt class="text-gray-500">Subtotal</dt><dd>L {{ number_format($pedido->subtotal, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">Envío</dt><dd>L {{ number_format($pedido->tarifa_envio, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">ISV</dt><dd>L {{ number_format($pedido->isv, 2) }}</dd></div>
                <div class="flex justify-between pt-1 text-base font-bold text-gray-800 dark:text-white"><dt>Total</dt><dd>L {{ number_format($pedido->total, 2) }}</dd></div>
                @if ($pedido->comision)
                    <div class="flex justify-between text-[#459361]"><dt>Comisión PideYa ({{ number_format($pedido->comision->porcentaje, 0) }} %)</dt><dd>L {{ number_format($pedido->comision->monto_comision, 2) }}</dd></div>
                @endif
                @if ($factura)
                    <div class="flex justify-between"><dt class="text-gray-500">Factura</dt>
                        <dd><a href="{{ route('admin.facturas.show', $factura) }}" target="_blank" class="font-semibold text-[#459361] hover:underline">{{ $factura->numeroFormateado() }}</a></dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="space-y-5">
            {{-- El admin puede corregir el estado de cualquier pedido --}}
            <form method="POST" action="{{ route('pedidos.estado', $pedido) }}" class="{{ $tarjeta }} space-y-3">
                @csrf
                @method('PATCH')
                <h2 class="font-semibold text-gray-800 dark:text-white">Cambiar estado</h2>
                <select name="id_estado" class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white">
                    @foreach ($estados as $estado)
                        <option value="{{ $estado->id_estado }}" @selected($estado->id_estado === $pedido->id_estado)>{{ $estado->nombre }}</option>
                    @endforeach
                </select>
                <textarea name="motivo_cancelacion" rows="2" maxlength="255" placeholder="Motivo (solo si se cancela)"
                          class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">{{ $pedido->motivo_cancelacion }}</textarea>
                @error('id_estado') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <button class="w-full rounded-lg bg-[#022c22] py-2 text-sm font-semibold text-white">Guardar estado</button>
                <p class="text-xs text-gray-500">Al marcarlo "Entregado" se registra la comisión y se emite la factura.</p>
            </form>

            <div class="{{ $tarjeta }} space-y-2 text-sm">
                <h2 class="font-semibold text-gray-800 dark:text-white">Entrega</h2>
                <p><span class="text-gray-500">Cliente:</span> {{ $pedido->cliente?->nombre }} {{ $pedido->cliente?->apellido }}</p>
                <p><span class="text-gray-500">Dirección:</span> {{ $pedido->direccion_entrega }}</p>
                <p><span class="text-gray-500">Distancia:</span> {{ number_format($pedido->distancia_km, 1) }} km</p>
            </div>

            <div class="{{ $tarjeta }}">
                <h2 class="font-semibold text-gray-800 dark:text-white">Historial</h2>
                <ol class="mt-3 space-y-3 border-s border-gray-200 ps-4 text-sm dark:border-gray-700">
                    <li><p class="font-medium">Pedido recibido</p><p class="text-xs text-gray-500">{{ $pedido->fecha_creacion?->format('d/m/Y h:i a') }}</p></li>
                    @foreach ($pedido->historialEstados->sortBy('fecha_cambio') as $cambio)
                        <li>
                            <p class="font-medium">{{ $cambio->estadoNuevo?->nombre }}</p>
                            <p class="text-xs text-gray-500">{{ \Illuminate\Support\Carbon::parse($cambio->fecha_cambio)->format('d/m/Y h:i a') }} · {{ $cambio->usuario?->nombre }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</div>
@endsection
