@extends('layouts.panel')

@section('titulo', 'PideYa - Repartidor')

@use('App\Helpers\FlujoPedido')

@php
    $tarjeta = 'rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800';
@endphp

@section('contenido')
<div class="space-y-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Hola, {{ auth()->user()->nombre }}</h1>
            <p class="text-sm text-gray-500">Zona: {{ $repartidor->zona?->nombre ?? 'Sin zona' }}</p>
        </div>

        @if ($repartidor->estado === 'ocupado')
            <span class="rounded-full bg-amber-100 px-5 py-2.5 font-semibold text-amber-800">Con un pedido</span>
        @else
            <form data-fetch data-metodo="PATCH" action="{{ route('repartidor.conexion') }}">
                @csrf
                @if ($repartidor->estado === 'disponible')
                    <button class="rounded-full bg-[#459361] px-5 py-2.5 font-semibold text-white">Conectado · Desconectarme</button>
                @else
                    <button class="rounded-full bg-gray-500 px-5 py-2.5 font-semibold text-white">Desconectado · Conectarme</button>
                @endif
            </form>
        @endif
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <div class="grid gap-4 sm:grid-cols-3">
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Entregas de hoy</p>
            <p class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">{{ $entregasHoy }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Ganado hoy (con propinas)</p>
            <p class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">L {{ number_format($gananciaHoy, 2) }}</p>
        </div>
        <div class="{{ $tarjeta }}">
            <p class="text-sm text-gray-500">Meta de la semana</p>
            @if ($meta)
                <p class="mt-1 text-2xl font-bold text-gray-800 dark:text-white">{{ $meta->entregas_realizadas }} / {{ $meta->meta_entregas }}</p>
                <div class="mt-2 h-2 rounded-full bg-gray-100 dark:bg-gray-700">
                    <div class="h-2 rounded-full bg-[#76BB20]" style="width: {{ min(100, $meta->entregas_realizadas * 100 / max(1, $meta->meta_entregas)) }}%"></div>
                </div>
                <p class="mt-1 text-xs text-gray-500">Bono: L {{ number_format($meta->bono, 2) }}</p>
            @else
                <p class="mt-1 text-sm text-gray-500">No tienes una meta activa.</p>
            @endif
        </div>
    </div>

    @if ($actual)
        @php $pedido = $actual->pedido; @endphp
        <div class="{{ $tarjeta }} space-y-4 border-[#459361]">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-3">
                    <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Pedido #{{ $pedido->id_pedido }}</h2>
                    <span class="rounded-full px-3 py-1 text-sm font-semibold {{ FlujoPedido::color($pedido->estado?->nombre) }}">{{ $pedido->estado?->nombre }}</span>
                </div>
                <span id="eta" class="rounded-full bg-[#022c22] px-4 py-1.5 text-sm font-semibold text-white">Calculando ruta...</span>
            </div>

            <div class="relative">
                <div id="mapa-entrega" class="relative z-0 h-80 w-full rounded-xl border border-gray-200 dark:border-gray-700"></div>
                <p class="pointer-events-none absolute top-3 left-3 z-[400] rounded-lg bg-white/90 px-3 py-1.5 text-xs font-semibold text-gray-800 shadow">
                    {{ $pedido->estado?->nombre === 'En Ruta' ? 'Vas hacia el cliente (2)' : 'Vas hacia el comercio (1)' }}
                </p>
            </div>

            <div class="flex flex-wrap gap-2 text-sm">
                <button type="button" id="btn-gps" class="rounded-lg border border-[#459361] px-4 py-2 font-semibold text-[#459361]">Activar GPS</button>
                <button type="button" id="btn-simular" class="rounded-lg border border-gray-300 px-4 py-2 font-semibold text-gray-700 dark:text-gray-300">Simular recorrido (demo)</button>
                <span id="estado-gps" class="self-center text-gray-500"></span>
            </div>

            <div class="grid gap-4 text-sm sm:grid-cols-3">
                <div>
                    <p class="font-semibold text-gray-800 dark:text-white">1. Recoger en</p>
                    <p>{{ $pedido->comercio?->nombre }} · {{ $pedido->sucursal?->nombre }}</p>
                    <p class="text-gray-500">{{ $pedido->sucursal?->direccion }}</p>
                </div>
                <div>
                    <p class="font-semibold text-gray-800 dark:text-white">2. Entregar a</p>
                    <p>{{ $pedido->cliente?->nombre }} {{ $pedido->cliente?->apellido }}</p>
                    @if ($pedido->cliente?->telefono)
                        <a href="tel:{{ $pedido->cliente->telefono }}" class="font-semibold text-[#459361]">{{ $pedido->cliente->telefono }}</a>
                    @endif
                    <p class="text-gray-500">{{ $pedido->direccion_entrega }}</p>
                    @if ($pedido->instrucciones_entrega)
                        <p class="text-gray-500">Ref: {{ $pedido->instrucciones_entrega }}</p>
                    @endif
                </div>
                <div>
                    <p class="font-semibold text-gray-800 dark:text-white">Productos</p>
                    @foreach ($pedido->detalles as $detalle)
                        <p><span class="font-semibold">{{ $detalle->cantidad }}x</span> {{ $detalle->nombre_producto }}</p>
                    @endforeach
                    <p class="mt-1 text-gray-500">Total L {{ number_format($pedido->total, 2) }} · pagado con tarjeta</p>
                    <p class="text-gray-500">Ganas L {{ number_format($pedido->pago_repartidor + $pedido->propina, 2) }}</p>
                </div>
            </div>

            @if ($pedido->descuento_tercera_edad > 0)
                <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                    Al entregar, pide la identidad del cliente: tiene descuento de tercera edad.
                </p>
            @endif

            @if ($pedido->estado?->nombre === 'Asignado a Repartidor' && !$pedido->fecha_listo)
                <p class="rounded-lg bg-amber-50 px-4 py-3 text-sm font-semibold text-amber-800">
                    El comercio está preparando el pedido. Te avisaremos aquí cuando esté listo para recoger.
                </p>
            @elseif ($pedido->estado?->nombre === 'Asignado a Repartidor')
                <p class="rounded-lg bg-green-50 px-4 py-3 text-sm font-semibold text-green-800">
                    ¡Pedido listo! Pasa a recogerlo al comercio.
                </p>
                <form data-fetch data-metodo="PATCH" action="{{ route('repartidor.recoger', $actual->id_asignacion) }}">
                    @csrf
                    <button class="w-full rounded-lg bg-[#459361] px-4 py-3 font-semibold text-white">Ya recogí el pedido</button>
                </form>
            @elseif ($pedido->estado?->nombre === 'En Ruta')
                <form data-fetch data-metodo="PATCH" data-confirmar="¿Confirmas que entregaste el pedido #{{ $pedido->id_pedido }}?"
                      action="{{ route('repartidor.entregar', $actual->id_asignacion) }}">
                    @csrf
                    <button class="w-full rounded-lg bg-[#022c22] px-4 py-3 font-semibold text-white">Entregué el pedido</button>
                </form>
            @endif
        </div>
    @endif

    {{-- Pedidos de la zona que buscan repartidor: le salen a todos y lo toma el más cercano que acepte --}}
    @if ($repartidor->estado === 'disponible')
        <div class="{{ $tarjeta }} border-[#76BB20]">
            <h2 class="font-semibold text-gray-800 dark:text-white">Pedidos disponibles en tu zona</h2>
            <p class="text-xs text-gray-500">El primero que acepte se lo lleva. Si varios aceptan al mismo tiempo, gana el más cercano al comercio.</p>

            @forelse ($disponibles as $pedido)
                <div class="mt-3 rounded-xl border border-gray-200 p-4 text-sm dark:border-gray-700" data-disponible="{{ $pedido->id_pedido }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div>
                            <p class="font-semibold text-gray-800 dark:text-white">Pedido #{{ $pedido->id_pedido }} · {{ $pedido->comercio?->nombre }}</p>
                            <p class="text-gray-500">Recoger en: {{ $pedido->sucursal?->direccion }}</p>
                            <p class="text-gray-500">
                                {{ $pedido->distancia_repartidor < 999 ? 'Estás a ' . number_format($pedido->distancia_repartidor, 1) . ' km del comercio · ' : '' }}
                                Entrega de {{ number_format($pedido->distancia_km, 1) }} km · Ganas L {{ number_format($pedido->pago_repartidor + $pedido->propina, 2) }}
                            </p>
                        </div>
                        <button type="button" data-postular="{{ $pedido->id_pedido }}"
                                class="rounded-lg bg-[#459361] px-5 py-2 font-semibold text-white disabled:opacity-60">Aceptar</button>
                    </div>
                    <p data-resultado class="mt-2 hidden rounded-lg px-3 py-2 font-semibold"></p>
                </div>
            @empty
                <p class="mt-2 text-sm text-gray-500">No hay pedidos buscando repartidor en tu zona ahora.</p>
            @endforelse
        </div>
    @endif

    <div class="{{ $tarjeta }}">
        <h2 class="font-semibold text-gray-800 dark:text-white">Pedidos por aceptar</h2>

        @forelse ($pendientes as $asignacion)
            <div class="mt-3 rounded-xl border border-gray-200 p-4 text-sm dark:border-gray-700" x-data="{ rechazar: false }">
                <p class="font-semibold text-gray-800 dark:text-white">Pedido #{{ $asignacion->id_pedido }} · {{ $asignacion->pedido->comercio?->nombre }}</p>
                <p class="text-gray-500">Recoger en: {{ $asignacion->pedido->sucursal?->direccion }}</p>
                <p class="text-gray-500">{{ number_format($asignacion->pedido->distancia_km, 1) }} km · Ganas L {{ number_format($asignacion->pedido->pago_repartidor, 2) }}</p>

                <div class="mt-3 flex gap-2" x-show="!rechazar">
                    <form data-fetch data-metodo="PATCH" action="{{ route('repartidor.aceptar', $asignacion->id_asignacion) }}" class="flex-1">
                        @csrf
                        <button class="w-full rounded-lg bg-[#459361] px-4 py-2 font-semibold text-white">Aceptar</button>
                    </form>
                    <button type="button" @click="rechazar = true" class="rounded-lg border border-red-200 px-4 py-2 font-semibold text-red-600">Rechazar</button>
                </div>

                <form x-show="rechazar" x-cloak data-fetch data-metodo="PATCH"
                      action="{{ route('repartidor.rechazar', $asignacion->id_asignacion) }}" class="mt-3 space-y-2">
                    @csrf
                    <input name="motivo" maxlength="255" placeholder="Motivo (por ejemplo: estoy lejos)"
                           class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white">
                    <button class="w-full rounded-lg bg-red-600 px-4 py-2 font-semibold text-white">Confirmar rechazo</button>
                </form>
            </div>
        @empty
            <p class="mt-2 text-sm text-gray-500">
                {{ $repartidor->estado === 'desconectado' ? 'Conéctate para recibir pedidos.' : 'Todavía no te han asignado pedidos.' }}
            </p>
        @endforelse
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')

<script>
const firmaActual = @json($firma);
const urlNovedades = @json(route('repartidor.novedades'));
const disponiblesAlCargar = @json($disponibles->pluck('id_pedido'));
let postulando = false;

// Sonido de pedido nuevo (el navegador lo permite después del primer clic en la página)
let audio = null;
document.addEventListener('click', () => { audio ??= new (window.AudioContext || window.webkitAudioContext)(); }, { once: true });
function sonar() {
    if (!audio) return;
    [0, 0.3].forEach((retraso) => {
        const tono = audio.createOscillator();
        const volumen = audio.createGain();
        tono.frequency.value = 660;
        volumen.gain.value = 0.25;
        tono.connect(volumen).connect(audio.destination);
        tono.start(audio.currentTime + retraso);
        tono.stop(audio.currentTime + retraso + 0.18);
    });
}

async function revisarNovedades() {
    if ((typeof simulando !== 'undefined' && simulando) || postulando) return;
    const r = await fetch(urlNovedades, { headers: { Accept: 'application/json' } }).then((x) => x.json()).catch(() => null);
    if (!r || r.firma === firmaActual) return;
    const hayNuevo = r.disponibles.some((id) => !disponiblesAlCargar.includes(id));
    // la L en la firma significa que el comercio marcó el pedido como listo
    const quedoListo = r.firma.split('#')[1].includes('L') && !firmaActual.split('#')[1].includes('L');
    if (hayNuevo || quedoListo) sonar();
    setTimeout(() => location.reload(), hayNuevo || quedoListo ? 1200 : 0);
}

setInterval(revisarNovedades, 5000);
// si la ventana estaba minimizada o atrás, el navegador frena el intervalo: al volver se revisa de una vez
document.addEventListener('visibilitychange', () => { if (!document.hidden) revisarNovedades(); });

// Aceptar: se postula y se pregunta cada segundo quién ganó al cerrar la ventana
document.querySelectorAll('[data-postular]').forEach(function (boton) {
    boton.addEventListener('click', async function () {
        const id = boton.dataset.postular;
        const tarjeta = boton.closest('[data-disponible]');
        const aviso = tarjeta.querySelector('[data-resultado]');
        const pedir = (url, metodo) => fetch(url, {
            method: metodo,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': tokenCsrf },
        }).then((x) => x.json());
        const mostrar = (texto, clases) => {
            aviso.textContent = texto;
            aviso.className = 'mt-2 rounded-lg px-3 py-2 font-semibold ' + clases;
        };

        postulando = true;
        boton.disabled = true;
        boton.textContent = 'Aceptado';

        let r = await pedir(`/repartidor/pedidos/${id}/postular`, 'POST').catch(() => ({ message: 'Sin conexión.' }));
        while (r.estado === 'esperando') {
            mostrar(`Confirmando (${r.segundos} s)...`, 'bg-amber-50 text-amber-800');
            await new Promise((listo) => setTimeout(listo, 1000));
            r = await pedir(`/repartidor/pedidos/${id}/resultado`, 'GET').catch(() => ({ estado: 'esperando', segundos: 0 }));
        }

        if (r.estado === 'ganaste') {
            mostrar('¡El pedido es tuyo! Abriendo la entrega...', 'bg-green-100 text-green-800');
            setTimeout(() => location.reload(), 1500);
        } else {
            mostrar(r.message || 'Lo tomó un repartidor más cercano al comercio.', 'bg-gray-100 text-gray-600');
            postulando = false;
        }
    });
});
</script>

@if ($actual)
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@include('partials.seguimiento')
<script>
const datos = @json($seguimiento);
const urlUbicacion = @json(route('repartidor.ubicacion'));
const enCamino = datos.estado === 'En Ruta';
const destino = enCamino ? datos.destino : datos.comercio;

const mapa = Seguimiento.mapa('mapa-entrega', [datos.comercio, datos.destino, datos.repartidor].filter(Boolean));
L.marker([datos.comercio.lat, datos.comercio.lng], { icon: Seguimiento.pin('1', '#459361') }).bindPopup(datos.comercio.nombre).addTo(mapa);
L.marker([datos.destino.lat, datos.destino.lng], { icon: Seguimiento.pin('2', '#022c22') }).bindPopup(datos.destino.direccion).addTo(mapa);

const textoEta = document.getElementById('eta');
const textoGps = document.getElementById('estado-gps');
let posicion = datos.repartidor;
let marcaMoto = null;
let lineaRuta = null;
let origenRuta = null;
let ultimoEnvio = 0;
let vigilancia = null;
let simulando = false;

async function enviarUbicacion(forzar = false) {
    if (!posicion || (!forzar && Date.now() - ultimoEnvio < 10000)) return;
    ultimoEnvio = Date.now();
    await fetch(urlUbicacion, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tokenCsrf },
        body: JSON.stringify({ latitud: posicion.lat, longitud: posicion.lng }),
    }).catch(() => {});
}

// Solo se vuelve a pedir la ruta a OSRM si la moto avanzó más de 100 m
async function actualizarRuta() {
    const desde = posicion ?? datos.comercio;
    if (origenRuta && Seguimiento.distanciaKm(origenRuta, desde) < 0.1) return;
    origenRuta = desde;
    const r = await Seguimiento.ruta(desde, posicion ? destino : datos.destino);
    lineaRuta = Seguimiento.linea(mapa, r.puntos, lineaRuta, r.porCalle);
    textoEta.textContent = Seguimiento.textoEta(r) + (r.porCalle ? '' : ' (línea recta)');
    return r;
}

function moverMoto(lat, lng) {
    posicion = { lat, lng };
    if (marcaMoto) {
        marcaMoto.setLatLng([lat, lng]);
    } else {
        marcaMoto = L.marker([lat, lng], { icon: Seguimiento.moto, zIndexOffset: 1000 }).addTo(mapa);
    }
}

if (posicion) moverMoto(posicion.lat, posicion.lng);
actualizarRuta();

document.getElementById('btn-gps').addEventListener('click', function () {
    if (!navigator.geolocation) {
        textoGps.textContent = 'Este navegador no tiene GPS.';
        return;
    }
    textoGps.textContent = 'Buscando tu ubicación...';
    vigilancia = navigator.geolocation.watchPosition(function (p) {
        if (simulando) return;
        moverMoto(p.coords.latitude, p.coords.longitude);
        actualizarRuta();
        enviarUbicacion();
        textoGps.textContent = 'GPS activo';
    }, function () {
        textoGps.textContent = 'No se pudo usar el GPS (revisa el permiso).';
    }, { enableHighAccuracy: true, maximumAge: 5000 });
    this.disabled = true;
});

// Demo: la ruta se manda una vez al servidor y él calcula la posición según el tiempo,
// así el cliente la ve avanzar aunque esta ventana quede en segundo plano
const urlSimular = @json(route('repartidor.simular'));
const SEGUNDOS_SIMULACION = 45;

document.getElementById('btn-simular').addEventListener('click', async function () {
    if (simulando) return;
    simulando = true;
    this.disabled = true;
    textoGps.textContent = 'Simulando recorrido...';

    const inicio = posicion && Seguimiento.distanciaKm(posicion, destino) > 0.2
        ? posicion
        : (enCamino ? datos.comercio : { lat: destino.lat + 0.012, lng: destino.lng - 0.012 });
    const r = await Seguimiento.ruta(inicio, destino);
    const salto = Math.max(1, Math.floor(r.puntos.length / 80));
    const puntos = r.puntos.filter((_, i) => i % salto === 0).concat([destino]);

    await fetch(urlSimular, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': tokenCsrf },
        body: JSON.stringify({ puntos, segundos: SEGUNDOS_SIMULACION, km: r.km, min: r.min }),
    }).catch(() => {});

    const comienzo = Date.now();
    const boton = this;
    const reloj = setInterval(function () {
        const avance = Math.min(1, (Date.now() - comienzo) / (SEGUNDOS_SIMULACION * 1000));
        const p = Seguimiento.interpolar(puntos, avance);
        moverMoto(p.lat, p.lng);
        lineaRuta = Seguimiento.linea(mapa, [p].concat(puntos.slice(Math.ceil(avance * (puntos.length - 1)))), lineaRuta, r.porCalle);
        textoEta.textContent = Seguimiento.textoEta({ km: r.km * (1 - avance), min: r.min * (1 - avance) });

        if (avance >= 1) {
            clearInterval(reloj);
            origenRuta = posicion;
            textoEta.textContent = enCamino ? 'Llegaste con el cliente' : 'Llegaste al comercio';
            textoGps.textContent = enCamino ? '' : 'Recoge el pedido en el comercio y toca "Ya recogí el pedido".';
            simulando = false;
            boton.disabled = false;
        }
    }, 500);
});
</script>
@endif
@endpush