@extends('layouts.panel')

@section('titulo', 'PideYa - Sucursales')

@section('contenido')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

<div class="grid gap-6 lg:grid-cols-2">

    <form id="form-sucursal" class="space-y-4 rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Nueva sucursal</h1>

        <div id="errores" class="hidden rounded-lg bg-red-50 p-3 text-sm text-red-700"></div>

        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre de la sucursal</label>
            <input type="text" name="nombre" maxlength="120" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Ciudad</label>
                <select id="ciudad" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                    @foreach ($ciudades as $ciudad)
                        <option value="{{ $ciudad->id_ciudad }}">{{ $ciudad->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Zona</label>
                <select id="zona" name="id_zona" required
                        class="w-full rounded-lg border border-gray-300 px-3 py-2"></select>
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Dirección</label>
            <div class="flex gap-2">
                <input type="text" name="direccion" id="direccion" maxlength="255" required
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <button type="button" id="buscar-direccion"
                        class="shrink-0 rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">
                    Buscar en el mapa
                </button>
            </div>
            <p id="aviso-busqueda" class="mt-1 hidden text-xs text-gray-500"></p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Teléfono (8 dígitos)</label>
            <input type="text" name="telefono" maxlength="8" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Toca el mapa para marcar la ubicación</label>
            <p class="mb-2 text-xs text-gray-500">Los pines verdes son las sucursales que ya tienes; el azul es la nueva.</p>
            <div id="mapa" class="relative z-0 h-72 w-full rounded-lg border border-gray-300"></div>
            <p id="coordenadas" class="mt-1 text-xs text-gray-500">Aún no has marcado un punto.</p>
            <input type="hidden" name="latitud" id="latitud">
            <input type="hidden" name="longitud" id="longitud">
        </div>

        <button type="submit" class="w-full rounded-lg bg-[#459361] py-2 font-semibold text-white">Guardar sucursal</button>
    </form>

    <div class="h-fit space-y-4 rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
        <h2 class="text-xl font-semibold text-gray-800 dark:text-white">Mis sucursales</h2>
        <div id="lista" class="space-y-3"></div>
        <p id="vacio" class="hidden text-sm text-gray-500">Todavía no tienes sucursales registradas.</p>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
const zonasPorCiudad = @json($ciudades->mapWithKeys(fn ($c) => [$c->id_ciudad => $c->zonas->map(fn ($z) => ['id' => $z->id_zona, 'nombre' => $z->nombre])->values()]));
const csrf = document.querySelector('meta[name="csrf-token"]').content;
const rutas = {
    lista: @json(route('sucursales.lista')),
    guardar: @json(route('sucursales.store')),
    base: @json(url('/comercio/sucursales')),
};

const selectCiudad = document.getElementById('ciudad');
const selectZona = document.getElementById('zona');
const formulario = document.getElementById('form-sucursal');
const cajaErrores = document.getElementById('errores');
const contenedorLista = document.getElementById('lista');
const textoVacio = document.getElementById('vacio');
const campoLat = document.getElementById('latitud');
const campoLng = document.getElementById('longitud');
const textoCoordenadas = document.getElementById('coordenadas');

function cargarZonas() {
    selectZona.replaceChildren();
    (zonasPorCiudad[selectCiudad.value] || []).forEach(function (zona) {
        const opcion = document.createElement('option');
        opcion.value = zona.id;
        opcion.textContent = zona.nombre;
        selectZona.appendChild(opcion);
    });
}

selectCiudad.addEventListener('change', cargarZonas);
cargarZonas();

const mapa = L.map('mapa').setView([14.0723, -87.1921], 12);
L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '&copy; OpenStreetMap'
}).addTo(mapa);

let marcador = null;

// Sucursales que ya existen: pin verde (activa) o gris (inactiva); el pin azul es la nueva que se está marcando
const capaExistentes = L.layerGroup().addTo(mapa);
const pinesExistentes = {};
let primeraCarga = true;

function pinSucursal(activa) {
    const color = activa ? '#459361' : '#9ca3af';
    return L.divIcon({
        className: '',
        iconSize: [30, 40],
        iconAnchor: [15, 40],
        tooltipAnchor: [0, -36],
        html: '<svg width="30" height="40" viewBox="0 0 30 40" xmlns="http://www.w3.org/2000/svg">'
            + '<path d="M15 1C7.3 1 1 7.2 1 14.9 1 25.4 15 39 15 39s14-13.6 14-24.1C29 7.2 22.7 1 15 1Z" fill="' + color + '" stroke="#fff" stroke-width="2"/>'
            + '<circle cx="15" cy="15" r="5.5" fill="#fff"/></svg>',
    });
}

// El nombre va como texto para que no se pueda inyectar HTML en el mapa
function textoPlano(contenido) {
    const span = document.createElement('span');
    span.textContent = contenido;
    return span;
}

function dibujarExistentes(sucursales) {
    capaExistentes.clearLayers();
    sucursales.forEach(function (sucursal) {
        pinesExistentes[sucursal.id_sucursal] = L.marker([sucursal.latitud, sucursal.longitud], { icon: pinSucursal(sucursal.esta_activa) })
            .bindTooltip(textoPlano(sucursal.nombre + (sucursal.esta_activa ? '' : ' (inactiva)')), { direction: 'top' })
            .addTo(capaExistentes);
    });

    // Al abrir la página el mapa se encuadra en las sucursales que ya tiene
    if (primeraCarga && sucursales.length > 0) {
        const puntos = sucursales.map(function (s) { return [s.latitud, s.longitud]; });
        puntos.length > 1 ? mapa.fitBounds(puntos, { padding: [40, 40], maxZoom: 15 }) : mapa.setView(puntos[0], 15);
    }
    primeraCarga = false;
}

function colocarMarcador(lat, lng) {
    if (marcador) {
        marcador.setLatLng([lat, lng]);
    } else {
        marcador = L.marker([lat, lng]).addTo(mapa);
    }
    campoLat.value = lat.toFixed(7);
    campoLng.value = lng.toFixed(7);
    textoCoordenadas.textContent = 'Latitud ' + lat.toFixed(5) + ', Longitud ' + lng.toFixed(5);
}

mapa.on('click', function (evento) {
    colocarMarcador(evento.latlng.lat, evento.latlng.lng);
});

const campoDireccion = document.getElementById('direccion');
const botonBuscar = document.getElementById('buscar-direccion');
const avisoBusqueda = document.getElementById('aviso-busqueda');

function avisar(texto) {
    avisoBusqueda.textContent = texto;
    avisoBusqueda.classList.remove('hidden');
}

async function buscarDireccion() {
    const direccion = campoDireccion.value.trim();
    if (!direccion) {
        avisar('Escribe una dirección primero.');
        return;
    }

    const ciudad = selectCiudad.options[selectCiudad.selectedIndex]?.textContent || '';
    const consulta = [direccion, ciudad, 'Honduras'].filter(Boolean).join(', ');

    botonBuscar.disabled = true;
    avisar('Buscando...');

    try {
        const url = 'https://nominatim.openstreetmap.org/search?format=json&limit=1&countrycodes=hn&accept-language=es&q=' + encodeURIComponent(consulta);
        const respuesta = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const resultados = await respuesta.json();

        if (!resultados.length) {
            avisar('No encontramos esa dirección. Prueba con otro nombre o toca el mapa para marcarla.');
            return;
        }

        const lat = parseFloat(resultados[0].lat);
        const lng = parseFloat(resultados[0].lon);
        colocarMarcador(lat, lng);
        mapa.setView([lat, lng], 16);
        avisar('Ubicación encontrada. Si no es exacta, toca el mapa para moverla.');
    } catch (e) {
        avisar('No se pudo buscar ahora. Toca el mapa para marcar la ubicación.');
    } finally {
        botonBuscar.disabled = false;
    }
}

botonBuscar.addEventListener('click', buscarDireccion);

campoDireccion.addEventListener('keydown', function (evento) {
    if (evento.key === 'Enter') {
        evento.preventDefault();
        buscarDireccion();
    }
});

function mostrarErrores(mensajes) {
    cajaErrores.replaceChildren();
    mensajes.forEach(function (mensaje) {
        const linea = document.createElement('p');
        linea.textContent = mensaje;
        cajaErrores.appendChild(linea);
    });
    cajaErrores.classList.remove('hidden');
}

async function peticion(url, metodo, cuerpo) {
    const respuesta = await fetch(url, {
        method: metodo,
        headers: {
            'Content-Type': 'application/json',
            'Accept': 'application/json',
            'X-CSRF-TOKEN': csrf,
        },
        body: cuerpo ? JSON.stringify(cuerpo) : undefined,
    });
    const datos = await respuesta.json().catch(function () { return {}; });
    return { ok: respuesta.ok, estado: respuesta.status, datos: datos };
}

function crearTarjeta(sucursal) {
    const tarjeta = document.createElement('div');
    tarjeta.className = 'rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800';

    const encabezado = document.createElement('div');
    encabezado.className = 'flex items-center justify-between';

    const titulo = document.createElement('p');
    titulo.className = 'font-semibold text-gray-800 dark:text-white';
    titulo.textContent = sucursal.nombre;
    encabezado.appendChild(titulo);

    const etiqueta = document.createElement('span');
    etiqueta.className = sucursal.esta_activa
        ? 'rounded-full bg-[#76BB20] px-2 py-0.5 text-xs font-bold text-white'
        : 'rounded-full bg-gray-400 px-2 py-0.5 text-xs font-bold text-white';
    etiqueta.textContent = sucursal.esta_activa ? 'Activa' : 'Inactiva';
    encabezado.appendChild(etiqueta);
    tarjeta.appendChild(encabezado);

    const zona = sucursal.zona ? sucursal.zona.nombre + ', ' + sucursal.zona.ciudad.nombre : '';
    [zona, sucursal.direccion, 'Tel: ' + sucursal.telefono].forEach(function (texto) {
        const linea = document.createElement('p');
        linea.className = 'text-sm text-gray-600 dark:text-gray-300';
        linea.textContent = texto;
        tarjeta.appendChild(linea);
    });

    const acciones = document.createElement('div');
    acciones.className = 'mt-3 flex gap-4 text-sm font-semibold';

    const verMapa = document.createElement('button');
    verMapa.type = 'button';
    verMapa.className = 'text-[#459361]';
    verMapa.textContent = 'Ver en mapa';
    verMapa.addEventListener('click', function () {
        mapa.setView([sucursal.latitud, sucursal.longitud], 16);
        pinesExistentes[sucursal.id_sucursal]?.openTooltip();
        document.getElementById('mapa').scrollIntoView({ behavior: 'smooth', block: 'center' });
    });
    acciones.appendChild(verMapa);

    const alternar = document.createElement('button');
    alternar.type = 'button';
    alternar.className = 'text-gray-600 dark:text-gray-300';
    alternar.textContent = sucursal.esta_activa ? 'Desactivar' : 'Activar';
    alternar.addEventListener('click', async function () {
        await peticion(rutas.base + '/' + sucursal.id_sucursal + '/estado', 'PATCH');
        cargarLista();
    });
    acciones.appendChild(alternar);

    const eliminar = document.createElement('button');
    eliminar.type = 'button';
    eliminar.className = 'text-red-600';
    eliminar.textContent = 'Eliminar';
    eliminar.addEventListener('click', async function () {
        if (!confirm('¿Eliminar esta sucursal?')) {
            return;
        }
        const resultado = await peticion(rutas.base + '/' + sucursal.id_sucursal, 'DELETE');
        if (!resultado.ok) {
            mostrarErrores([resultado.datos.message || 'No se pudo eliminar la sucursal.']);
            return;
        }
        cargarLista();
    });
    acciones.appendChild(eliminar);

    tarjeta.appendChild(acciones);
    return tarjeta;
}

async function cargarLista() {
    const resultado = await peticion(rutas.lista, 'GET');
    contenedorLista.replaceChildren();
    const sucursales = resultado.datos;
    textoVacio.classList.toggle('hidden', sucursales.length > 0);
    sucursales.forEach(function (sucursal) {
        contenedorLista.appendChild(crearTarjeta(sucursal));
    });
    dibujarExistentes(sucursales);
}

formulario.addEventListener('submit', async function (evento) {
    evento.preventDefault();
    cajaErrores.classList.add('hidden');

    const datos = Object.fromEntries(new FormData(formulario));
    const resultado = await peticion(rutas.guardar, 'POST', datos);

    if (resultado.estado === 422) {
        mostrarErrores(Object.values(resultado.datos.errors).flat());
        return;
    }
    if (!resultado.ok) {
        mostrarErrores(['No se pudo guardar la sucursal.']);
        return;
    }

    formulario.reset();
    cargarZonas();
    if (marcador) {
        mapa.removeLayer(marcador);
        marcador = null;
    }
    textoCoordenadas.textContent = 'Aún no has marcado un punto.';
    cargarLista();
});

cargarLista();
</script>
@endpush
