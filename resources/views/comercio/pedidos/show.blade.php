@extends('layouts.panel')

@section('titulo', 'PideYa - Pedido #' . $pedido->id_pedido)

@use('App\Helpers\FlujoPedido')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
@endphp

@section('contenido')
<div class="space-y-5">
    <div>
        <a href="{{ route('comercio.pedidos.index') }}" class="text-sm font-semibold text-[#459361] hover:underline">← Volver a pedidos</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Pedido #{{ $pedido->id_pedido }}</h1>
            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ FlujoPedido::color($pedido->estado?->nombre) }}">{{ $pedido->estado?->nombre }}</span>
        </div>
        <p class="mt-1 text-sm text-gray-500">{{ $pedido->fecha_creacion?->format('d/m/Y h:i a') }} · {{ $pedido->sucursal?->nombre }}</p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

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
                                <p class="text-xs text-gray-500">+ {{ $opcion->nombre_opcion }}
                                    @if ($opcion->precio_adicional > 0) (L {{ number_format($opcion->precio_adicional, 2) }}) @endif
                                </p>
                            @endforeach
                            @if ($detalle->notas_comercio)
                                <p class="mt-1 rounded bg-amber-50 px-2 py-1 text-xs text-amber-800">Nota: {{ $detalle->notas_comercio }}</p>
                            @endif
                        </div>
                        <p class="whitespace-nowrap font-semibold text-gray-800 dark:text-white">L {{ number_format($detalle->subtotal_linea, 2) }}</p>
                    </div>
                @endforeach
            </div>

            <dl class="mt-3 space-y-1 border-t border-gray-100 pt-3 text-sm dark:border-gray-700">
                <div class="flex justify-between"><dt class="text-gray-500">Subtotal</dt><dd>L {{ number_format($pedido->subtotal, 2) }}</dd></div>
                @if ($pedido->descuento > 0)
                    <div class="flex justify-between text-green-700"><dt>Descuento</dt><dd>- L {{ number_format($pedido->descuento, 2) }}</dd></div>
                @endif
                @if ($pedido->descuento_tercera_edad > 0)
                    <div class="flex justify-between text-green-700"><dt>Descuento tercera edad</dt><dd>- L {{ number_format($pedido->descuento_tercera_edad, 2) }}</dd></div>
                @endif
                <div class="flex justify-between"><dt class="text-gray-500">Envío</dt><dd>L {{ number_format($pedido->tarifa_envio, 2) }}</dd></div>
                <div class="flex justify-between"><dt class="text-gray-500">ISV</dt><dd>L {{ number_format($pedido->isv, 2) }}</dd></div>
                @if ($pedido->propina > 0)
                    <div class="flex justify-between"><dt class="text-gray-500">Propina</dt><dd>L {{ number_format($pedido->propina, 2) }}</dd></div>
                @endif
                <div class="flex justify-between pt-1 text-base font-bold text-gray-800 dark:text-white"><dt>Total</dt><dd>L {{ number_format($pedido->total, 2) }}</dd></div>
            </dl>
        </div>

        <div class="space-y-5">
            @if (FlujoPedido::puedeMarcarListo($pedido))
                <div class="{{ $tarjeta }} space-y-3">
                    <h2 class="font-semibold text-gray-800 dark:text-white">¿Qué sigue?</h2>
                    <p class="text-sm text-gray-500">Cuando el pedido esté empacado, avisa para que el repartidor pase por él.</p>
                    <form data-fetch data-metodo="PATCH" action="{{ route('comercio.pedidos.listo', $pedido->id_pedido) }}">
                        @csrf
                        <button class="w-full rounded-lg bg-[#459361] px-4 py-2.5 font-semibold text-white">Pedido listo para recoger</button>
                    </form>
                </div>
            @elseif ($pedido->fecha_listo && $pedido->estado?->nombre === 'Asignado a Repartidor')
                <div class="{{ $tarjeta }} space-y-1 text-sm">
                    <h2 class="font-semibold text-gray-800 dark:text-white">Listo para recoger</h2>
                    <p class="text-gray-500">Avisaste a las {{ $pedido->fecha_listo->format('H:i') }}. El repartidor viene en camino al comercio.</p>
                </div>
            @endif

            @if ($siguientes)
                <div class="{{ $tarjeta }} space-y-3" x-data="{ rechazar: false }">
                    <h2 class="font-semibold text-gray-800 dark:text-white">¿Qué sigue?</h2>
                    @foreach ($siguientes as $destino)
                        @continue($destino === 'Cancelado')
                        <form data-fetch data-metodo="PATCH" action="{{ route('comercio.pedidos.estado', $pedido->id_pedido) }}">
                            @csrf
                            <input type="hidden" name="estado" value="{{ $destino }}">
                            <button class="w-full rounded-lg bg-[#459361] px-4 py-2.5 font-semibold text-white">{{ FlujoPedido::ACCIONES[$destino] }}</button>
                        </form>
                    @endforeach

                    @if (in_array('Cancelado', $siguientes, true))
                        <button type="button" x-show="!rechazar" @click="rechazar = true"
                                class="w-full rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-600">Rechazar pedido</button>
                        <form x-show="rechazar" x-cloak data-fetch data-metodo="PATCH" data-confirmar="¿Rechazar el pedido #{{ $pedido->id_pedido }}?"
                              action="{{ route('comercio.pedidos.estado', $pedido->id_pedido) }}" class="space-y-2">
                            @csrf
                            <input type="hidden" name="estado" value="Cancelado">
                            <textarea name="motivo" rows="2" maxlength="255" placeholder="Motivo (por ejemplo: producto agotado)"
                                      class="w-full rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white"></textarea>
                            <button class="w-full rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Confirmar rechazo</button>
                        </form>
                    @endif
                </div>
            @endif

            @if (in_array($pedido->estado?->nombre, ['En Cocina', 'Asignado a Repartidor', 'En Ruta', 'Entregado'], true))
                <div class="{{ $tarjeta }} space-y-2 text-sm">
                    <h2 class="font-semibold text-gray-800 dark:text-white">Repartidor</h2>
                    @if ($asignacion)
                        <p class="font-medium">{{ $asignacion->repartidor?->usuario?->nombre }} {{ $asignacion->repartidor?->usuario?->apellido }}</p>
                        <p class="text-gray-500">
                            {{ match ($asignacion->estado) { 'asignada' => 'Esperando que acepte', 'aceptada' => 'Aceptó el pedido', default => 'Entregó el pedido' } }}
                        </p>
                    @else
                        @php $avisados = $pedido->repartidoresElegibles()->count(); @endphp
                        <p class="font-medium text-amber-700">Esperando que un repartidor acepte</p>
                        <p class="text-gray-500">
                            {{ $avisados > 0
                                ? 'Se avisó a ' . $avisados . ' ' . ($avisados === 1 ? 'repartidor' : 'repartidores') . ' de la zona. El primero que acepte se lo lleva; si aceptan al mismo tiempo, gana el más cercano.'
                                : 'No hay repartidores disponibles en la zona ahora. En cuanto uno se conecte, le aparecerá el pedido.' }}
                        </p>
                    @endif
                </div>
            @endif

            <div class="{{ $tarjeta }} space-y-2 text-sm">
                <h2 class="font-semibold text-gray-800 dark:text-white">Entrega</h2>
                <p><span class="text-gray-500">Cliente:</span> {{ $pedido->cliente?->nombre }} {{ $pedido->cliente?->apellido }}</p>
                <p><span class="text-gray-500">Dirección:</span> {{ $pedido->direccion_entrega }}</p>
                @if ($pedido->instrucciones_entrega)
                    <p><span class="text-gray-500">Indicaciones:</span> {{ $pedido->instrucciones_entrega }}</p>
                @endif
                <p><span class="text-gray-500">Distancia:</span> {{ number_format($pedido->distancia_km, 1) }} km</p>
                @if ($pedido->motivo_cancelacion)
                    <p class="rounded bg-red-50 px-2 py-1 text-red-700">Motivo de cancelación: {{ $pedido->motivo_cancelacion }}</p>
                @endif
            </div>

            <div class="{{ $tarjeta }}">
                <h2 class="font-semibold text-gray-800 dark:text-white">Historial</h2>
                <ol class="mt-3 space-y-3 border-s border-gray-200 ps-4 text-sm dark:border-gray-700">
                    <li>
                        <p class="font-medium">Pedido recibido</p>
                        <p class="text-xs text-gray-500">{{ $pedido->fecha_creacion?->format('d/m/Y h:i a') }}</p>
                    </li>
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

@push('scripts')
@include('admin.partials.formularios')
@endpush
