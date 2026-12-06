@extends('layouts.cliente')

@section('titulo', 'PideYa - Pedido #' . $pedido->id_pedido)

@use('App\Helpers\FlujoPedido')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
    $estado = $seguimiento['estado'];
    $pasos = ['Recibido', 'En Cocina', 'Asignado a Repartidor', 'En Ruta', 'Entregado'];
    $actual = array_search($estado, $pasos, true);
    $repartidor = $seguimiento['repartidor']['nombre'] ?? 'El repartidor';
    $mensaje = match ($estado) {
        'Recibido'              => 'Esperando que el comercio acepte tu pedido',
        'En Cocina'             => 'El comercio está preparando tu pedido y buscando repartidor',
        'Asignado a Repartidor' => $pedido->fecha_listo
            ? "Tu pedido está listo. $repartidor va por él al comercio"
            : "$repartidor va por tu pedido; el comercio lo está terminando",
        'En Ruta'               => "$repartidor va en camino a tu casa",
        'Entregado'             => 'Tu pedido fue entregado. ¡Buen provecho!',
        default                 => 'Este pedido fue cancelado',
    };
@endphp

@section('contenido')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="mx-auto max-w-6xl space-y-5">
    <div>
        <a href="{{ route('cliente.pedidos.index') }}" class="text-sm font-semibold text-[#459361] hover:underline">← Mis pedidos</a>
        <div class="mt-2 flex flex-wrap items-center gap-3">
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Pedido #{{ $pedido->id_pedido }} · {{ $seguimiento['comercio']['nombre'] }}</h1>
            <span class="rounded-full px-3 py-1 text-sm font-semibold {{ FlujoPedido::color($estado) }}">{{ $estado }}</span>
        </div>
    </div>

    <div class="grid gap-5 lg:grid-cols-[1fr_20rem]">
        <div class="{{ $tarjeta }} space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <p class="font-semibold text-gray-800 dark:text-white">{{ $mensaje }}</p>
                <span id="eta" class="hidden rounded-full bg-[#022c22] px-4 py-1.5 text-sm font-semibold text-white"></span>
            </div>
            <div id="mapa-pedido" class="relative z-0 h-96 w-full rounded-xl border border-gray-200 dark:border-gray-700"></div>
            <p class="text-xs text-gray-500">1 = comercio · 2 = tu dirección ({{ $seguimiento['destino']['direccion'] }})</p>
        </div>

        <div class="space-y-5">
            @if ($estado !== 'Cancelado')
                <div class="{{ $tarjeta }}">
                    <h2 class="font-semibold text-gray-800 dark:text-white">Estado</h2>
                    <ol class="mt-3 space-y-3 text-sm">
                        @foreach ($pasos as $i => $paso)
                            <li class="flex items-center gap-3 {{ $i <= $actual ? 'text-gray-800 dark:text-white' : 'text-gray-400' }}">
                                <span class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $i < $actual ? 'bg-[#459361] text-white' : ($i === $actual ? 'bg-[#76BB20] text-white ring-4 ring-[#76BB20]/25' : 'bg-gray-100 dark:bg-gray-700') }}">
                                    {{ $i < $actual ? '✓' : $i + 1 }}
                                </span>
                                <span class="{{ $i === $actual ? 'font-semibold' : '' }}">{{ $paso }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endif

            <div class="{{ $tarjeta }} text-sm">
                <h2 class="font-semibold text-gray-800 dark:text-white">Tu pedido</h2>
                @foreach ($pedido->detalles as $detalle)
                    <div class="mt-2 flex justify-between gap-2">
                        <span><span class="font-semibold">{{ $detalle->cantidad }}x</span> {{ $detalle->nombre_producto }}</span>
                        <span>L {{ number_format($detalle->subtotal_linea, 2) }}</span>
                    </div>
                    @foreach ($detalle->opciones as $opcion)
                        <p class="text-xs text-gray-500">+ {{ $opcion->nombre_opcion }}</p>
                    @endforeach
                @endforeach
                <dl class="mt-3 space-y-1 border-t border-gray-100 pt-3 dark:border-gray-700">
                    <div class="flex justify-between"><dt class="text-gray-500">Envío</dt><dd>L {{ number_format($pedido->tarifa_envio, 2) }}</dd></div>
                    @if ($pedido->descuento > 0)
                        <div class="flex justify-between text-green-700"><dt>Descuento</dt><dd>- L {{ number_format($pedido->descuento, 2) }}</dd></div>
                    @endif
                    @if ($pedido->descuento_tercera_edad > 0)
                        <div class="flex justify-between text-green-700"><dt>Descuento tercera edad</dt><dd>- L {{ number_format($pedido->descuento_tercera_edad, 2) }}</dd></div>
                    @endif
                    @if ($pedido->propina > 0)
                        <div class="flex justify-between"><dt class="text-gray-500">Propina</dt><dd>L {{ number_format($pedido->propina, 2) }}</dd></div>
                    @endif
                    <div class="flex justify-between font-bold text-gray-800 dark:text-white"><dt>Total</dt><dd>L {{ number_format($pedido->total, 2) }}</dd></div>
                </dl>
                @if ($factura = $pedido->facturas->firstWhere('estado', 'emitida'))
                    <a href="{{ route('cliente.pedidos.factura', $pedido->id_pedido) }}" target="_blank"
                       class="mt-4 block rounded-lg border border-[#459361] py-2 text-center font-semibold text-[#459361]">
                        Ver factura {{ $factura->numeroFormateado() }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@include('partials.seguimiento')
<script>
const urlSeguimiento = @json(route('cliente.pedidos.seguimiento', $pedido->id_pedido));
let datos = @json($seguimiento);

const mapa = Seguimiento.mapa('mapa-pedido', [datos.comercio, datos.destino, datos.repartidor].filter(Boolean));
L.marker([datos.comercio.lat, datos.comercio.lng], { icon: Seguimiento.pin('1', '#459361') }).bindPopup(datos.comercio.nombre).addTo(mapa);
L.marker([datos.destino.lat, datos.destino.lng], { icon: Seguimiento.pin('2', '#022c22') }).bindPopup('Tu dirección').addTo(mapa);

const textoEta = document.getElementById('eta');
let marcaMoto = null;
let lineaRuta = null;
let origenRuta = null;
let ultimaRuta = 0;

async function dibujar() {
    const moto = datos.repartidor;
    const enCamino = datos.estado === 'En Ruta';

    if (moto) {
        if (marcaMoto) {
            Seguimiento.deslizar(marcaMoto, moto, 1800);
        } else {
            marcaMoto = L.marker([moto.lat, moto.lng], { icon: Seguimiento.moto, zIndexOffset: 1000 }).addTo(mapa);
        }
    }

    // Si hay una simulación, el servidor ya manda la ruta que falta
    if (datos.simulacion) {
        lineaRuta = Seguimiento.linea(mapa, datos.simulacion.ruta, lineaRuta, true);
        mostrarEta({ km: datos.simulacion.km, min: datos.simulacion.min }, enCamino);
        origenRuta = null;
        return;
    }

    // OSRM solo si la moto avanzó 100 m o pasaron 30 s
    const desde = moto ?? datos.comercio;
    const movido = !origenRuta || Seguimiento.distanciaKm(origenRuta, desde) > 0.1;
    if (!movido && Date.now() - ultimaRuta < 30000) return;
    origenRuta = desde;
    ultimaRuta = Date.now();

    const hacia = moto && !enCamino ? datos.comercio : datos.destino;
    const r = await Seguimiento.ruta(desde, hacia);
    lineaRuta = Seguimiento.linea(mapa, r.puntos, lineaRuta, r.porCalle);
    if (moto) mostrarEta(r, enCamino);
}

function mostrarEta(r, enCamino) {
    textoEta.textContent = enCamino ? `Llega en ${Math.max(1, Math.round(r.min))} min · ${r.km.toFixed(1)} km` : `A ${r.km.toFixed(1)} km del comercio`;
    textoEta.classList.remove('hidden');
}

dibujar();

if (!['Entregado', 'Cancelado'].includes(datos.estado)) {
    setInterval(async function () {
        const nuevos = await fetch(urlSeguimiento, { headers: { Accept: 'application/json' } }).then((r) => r.json()).catch(() => null);
        if (!nuevos) return;
        if (nuevos.estado !== datos.estado || nuevos.listo !== datos.listo) {
            location.reload();
            return;
        }
        datos = nuevos;
        dibujar();
    }, 2000);
}
</script>
@endpush
