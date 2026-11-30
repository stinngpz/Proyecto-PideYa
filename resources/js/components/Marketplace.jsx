import { useEffect, useRef, useState } from 'react';
import { http, useDebounced, costoDelivery } from '../lib/pideya';

const TIEMPOS = [
    { v: '', t: 'Cualquier tiempo' },
    { v: '20', t: 'Hasta 20 min' },
    { v: '30', t: 'Hasta 30 min' },
    { v: '45', t: 'Hasta 45 min' },
];
const COSTOS = [
    { v: '', t: 'Cualquier costo' },
    { v: '0', t: 'Delivery gratis' },
    { v: '25', t: 'Hasta L 25' },
    { v: '35', t: 'Hasta L 35' },
];
const ORDENES = [
    { v: 'calificacion', t: 'Mejor calificados' },
    { v: 'tiempo', t: 'Más rápidos' },
    { v: 'costo', t: 'Delivery más barato' },
];

const claseSelect =
    'h-11 w-full rounded-xl border border-gray-300 bg-white px-3 text-sm text-gray-800 outline-none focus:border-[#459361] focus:ring-2 focus:ring-[#76BB20]/30 disabled:bg-gray-100 disabled:text-gray-400 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90 dark:disabled:bg-gray-800';

function Chip({ activo, onClick, children }) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={activo}
            className={`shrink-0 rounded-full border px-4 py-1.5 text-sm font-medium transition ${
                activo
                    ? 'border-[#459361] bg-[#459361] text-white'
                    : 'border-gray-300 bg-white text-gray-700 hover:border-[#459361] dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'
            }`}
        >
            {children}
        </button>
    );
}

function TarjetaComercio({ c }) {
    return (
        <a
            href={`/cliente/comercios/${c.id}`}
            className={`group block overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md dark:border-gray-800 dark:bg-gray-900 ${
                c.abierto ? '' : 'opacity-75'
            }`}
        >
            <div className="relative h-32 bg-gradient-to-br from-[#022c22] to-[#459361]">
                {c.banner && <img src={c.banner} alt="" loading="lazy" className="h-full w-full object-cover" />}
                {!c.abierto && (
                    <span className="absolute top-2 left-2 rounded-full bg-gray-900/80 px-2.5 py-0.5 text-xs font-semibold text-white">
                        Cerrado
                    </span>
                )}
                <span className="absolute -bottom-6 left-4 flex size-14 items-center justify-center overflow-hidden rounded-full border-2 border-white bg-[#F0E7E2] text-xl font-bold text-[#022c22] dark:border-gray-900">
                    {c.logo ? <img src={c.logo} alt="" className="size-full object-cover" /> : c.nombre.charAt(0)}
                </span>
            </div>

            <div className="px-4 pt-8 pb-4">
                <div className="flex items-start justify-between gap-2">
                    <h3 className="font-semibold text-gray-900 group-hover:text-[#459361] dark:text-white">{c.nombre}</h3>
                    <span className="flex shrink-0 items-center gap-1 text-sm font-semibold text-gray-800 dark:text-gray-200">
                        <span className="text-amber-500" aria-hidden="true">★</span>
                        {c.calificacion > 0 ? c.calificacion.toFixed(1) : 'Nuevo'}
                    </span>
                </div>
                <p className="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400">
                    {c.especialidades.length ? c.especialidades.join(' · ') : c.tipo}
                </p>
                <div className="mt-3 flex items-center gap-3 text-sm text-gray-600 dark:text-gray-300">
                    <span>{c.tiempo_promedio_min} min</span>
                    <span aria-hidden="true">·</span>
                    <span className={Number(c.costo_delivery) === 0 ? 'font-semibold text-[#459361]' : ''}>
                        Delivery {costoDelivery(c.costo_delivery)}
                    </span>
                </div>
            </div>
        </a>
    );
}

function Esqueleto() {
    return (
        <div className="animate-pulse overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-800">
            <div className="h-32 bg-gray-200 dark:bg-gray-800" />
            <div className="space-y-2 p-4 pt-8">
                <div className="h-4 w-2/3 rounded bg-gray-200 dark:bg-gray-800" />
                <div className="h-3 w-1/2 rounded bg-gray-200 dark:bg-gray-800" />
                <div className="h-3 w-3/4 rounded bg-gray-200 dark:bg-gray-800" />
            </div>
        </div>
    );
}

const leerUbicacion = () => {
    try {
        return JSON.parse(localStorage.getItem('pideya.ubicacion')) || {};
    } catch {
        return {};
    }
};

export default function Marketplace() {
    const inicial = new URLSearchParams(window.location.search).get('buscar') || '';
    const guardada = leerUbicacion();

    const [ciudades, setCiudades] = useState([]);
    const [tipos, setTipos] = useState([]);
    const [especialidades, setEspecialidades] = useState([]);

    const [buscar, setBuscar] = useState(inicial);
    const [ciudad, setCiudad] = useState(guardada.ciudad || '');
    const [zona, setZona] = useState(guardada.zona || '');
    const [tipo, setTipo] = useState('');
    const [especialidad, setEspecialidad] = useState('');
    const [tiempo, setTiempo] = useState('');
    const [costo, setCosto] = useState('');
    const [orden, setOrden] = useState('calificacion');

    const [pagina, setPagina] = useState(1);
    const [comercios, setComercios] = useState([]);
    const [total, setTotal] = useState(0);
    const [ultima, setUltima] = useState(1);
    const [cargando, setCargando] = useState(true);
    const [error, setError] = useState(null);

    const q = useDebounced(buscar.trim(), 300);
    const cancelar = useRef(null);

    // Catálogos para los filtros
    useEffect(() => {
        http.get('/api/ciudades').then((r) => setCiudades(r.data)).catch(() => {});
        http.get('/api/tipos-comercio').then((r) => setTipos(r.data)).catch(() => {});
        http.get('/api/especialidades').then((r) => setEspecialidades(r.data)).catch(() => {});
    }, []);

    // El buscador del encabezado también filtra en vivo
    useEffect(() => {
        const alEscribir = (e) => setBuscar(e.detail ?? '');
        window.addEventListener('pideya-buscar', alEscribir);
        return () => window.removeEventListener('pideya-buscar', alEscribir);
    }, []);

    useEffect(() => {
        localStorage.setItem('pideya.ubicacion', JSON.stringify({ ciudad, zona }));
    }, [ciudad, zona]);

    const zonas = ciudades.find((c) => String(c.id_ciudad) === String(ciudad))?.zonas ?? [];

    // Cada cambio de filtro vuelve a la primera página
    useEffect(() => setPagina(1), [q, ciudad, zona, tipo, especialidad, tiempo, costo, orden]);

    useEffect(() => {
        cancelar.current?.abort();
        const control = new AbortController();
        cancelar.current = control;

        setCargando(true);
        setError(null);

        const params = {
            page: pagina,
            orden,
            buscar: q || undefined,
            ciudad: ciudad || undefined,
            zona: zona || undefined,
            tipo: tipo || undefined,
            especialidad: especialidad || undefined,
            max_tiempo: tiempo || undefined,
            max_costo: costo === '' ? undefined : costo,
        };

        http.get('/api/comercios', { params, signal: control.signal })
            .then((r) => {
                setComercios((previos) => (pagina === 1 ? r.data.data : [...previos, ...r.data.data]));
                setTotal(r.data.total);
                setUltima(r.data.last_page);
                setCargando(false);
            })
            .catch((e) => {
                if (e.code === 'ERR_CANCELED') return;
                setError('No pudimos cargar los comercios. Intenta de nuevo.');
                setCargando(false);
            });

        return () => control.abort();
    }, [pagina, q, ciudad, zona, tipo, especialidad, tiempo, costo, orden]);

    const hayFiltros = buscar || ciudad || zona || tipo || especialidad || tiempo || costo !== '';
    const limpiar = () => {
        setBuscar('');
        setCiudad('');
        setZona('');
        setTipo('');
        setEspecialidad('');
        setTiempo('');
        setCosto('');
    };

    return (
        <div className="space-y-8">
            {/* Panel de búsqueda y filtros, flotando sobre la portada */}
            <section
                aria-label="Buscar comercios"
                className="relative z-10 -mt-24 space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-lg md:p-6 dark:border-gray-800 dark:bg-gray-900"
            >
                <div className="grid gap-3 md:grid-cols-[2fr_1fr_1fr]">
                    <label className="relative block">
                        <span className="sr-only">Buscar comercio o producto</span>
                        <svg className="pointer-events-none absolute top-1/2 left-3 size-5 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="11" cy="11" r="7" />
                            <path strokeLinecap="round" d="m20 20-3.5-3.5" />
                        </svg>
                        <input
                            type="search"
                            value={buscar}
                            onChange={(e) => setBuscar(e.target.value)}
                            placeholder="Buscar comercio, comida o producto..."
                            className={`${claseSelect} pl-10`}
                        />
                    </label>

                    <label className="block">
                        <span className="sr-only">Ciudad</span>
                        <select
                            value={ciudad}
                            onChange={(e) => {
                                setCiudad(e.target.value);
                                setZona('');
                            }}
                            className={claseSelect}
                        >
                            <option value="">Todas las ciudades</option>
                            {ciudades.map((c) => (
                                <option key={c.id_ciudad} value={c.id_ciudad}>{c.nombre}</option>
                            ))}
                        </select>
                    </label>

                    <label className="block">
                        <span className="sr-only">Zona</span>
                        <select value={zona} onChange={(e) => setZona(e.target.value)} disabled={!ciudad} className={claseSelect}>
                            <option value="">{ciudad ? 'Todas las zonas' : 'Elige una ciudad'}</option>
                            {zonas.map((z) => (
                                <option key={z.id_zona} value={z.id_zona}>{z.nombre}</option>
                            ))}
                        </select>
                    </label>
                </div>

                {especialidades.length > 0 && (
                    <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" role="group" aria-label="Tipo de comida">
                        <Chip activo={especialidad === ''} onClick={() => setEspecialidad('')}>Todas</Chip>
                        {especialidades.map((e) => (
                            <Chip key={e.id} activo={String(especialidad) === String(e.id)} onClick={() => setEspecialidad(String(e.id))}>
                                {e.nombre}
                            </Chip>
                        ))}
                    </div>
                )}

                <div className="grid gap-3 sm:grid-cols-3">
                    <label className="block">
                        <span className="sr-only">Tiempo estimado</span>
                        <select value={tiempo} onChange={(e) => setTiempo(e.target.value)} className={claseSelect}>
                            {TIEMPOS.map((o) => <option key={o.v} value={o.v}>{o.t}</option>)}
                        </select>
                    </label>
                    <label className="block">
                        <span className="sr-only">Costo de delivery</span>
                        <select value={costo} onChange={(e) => setCosto(e.target.value)} className={claseSelect}>
                            {COSTOS.map((o) => <option key={o.v} value={o.v}>{o.t}</option>)}
                        </select>
                    </label>
                    <label className="block">
                        <span className="sr-only">Ordenar por</span>
                        <select value={orden} onChange={(e) => setOrden(e.target.value)} className={claseSelect}>
                            {ORDENES.map((o) => <option key={o.v} value={o.v}>{o.t}</option>)}
                        </select>
                    </label>
                </div>
            </section>

            {tipos.length > 1 && (
                <section aria-label="Categorías">
                    <h2 className="mb-3 text-lg font-semibold text-gray-800 dark:text-white">Categorías</h2>
                    <div className="flex gap-2 overflow-x-auto pb-1">
                        <Chip activo={tipo === ''} onClick={() => setTipo('')}>Todo</Chip>
                        {tipos.map((t) => (
                            <Chip key={t.id_tipo_comercio} activo={String(tipo) === String(t.id_tipo_comercio)} onClick={() => setTipo(String(t.id_tipo_comercio))}>
                                {t.nombre}
                            </Chip>
                        ))}
                    </div>
                </section>
            )}

            <section aria-label="Comercios" aria-live="polite">
                <div className="mb-3 flex items-center justify-between">
                    <h2 className="text-lg font-semibold text-gray-800 dark:text-white">
                        {cargando && pagina === 1 ? 'Buscando...' : `${total} ${total === 1 ? 'comercio' : 'comercios'}`}
                    </h2>
                    {hayFiltros && (
                        <button type="button" onClick={limpiar} className="text-sm font-semibold text-[#459361] hover:underline">
                            Limpiar filtros
                        </button>
                    )}
                </div>

                {error && (
                    <div role="alert" className="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                        {error}
                    </div>
                )}

                <div className="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    {comercios.map((c) => <TarjetaComercio key={c.id} c={c} />)}
                    {cargando && Array.from({ length: pagina === 1 ? 8 : 4 }).map((_, i) => <Esqueleto key={i} />)}
                </div>

                {!cargando && !error && comercios.length === 0 && (
                    <div className="rounded-2xl border border-dashed border-gray-300 p-10 text-center dark:border-gray-700">
                        <p className="font-semibold text-gray-800 dark:text-white">No encontramos comercios con esos filtros</p>
                        <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Prueba con otra zona o quita algún filtro.</p>
                        {hayFiltros && (
                            <button type="button" onClick={limpiar} className="mt-4 rounded-lg bg-[#459361] px-4 py-2 text-sm font-semibold text-white">
                                Limpiar filtros
                            </button>
                        )}
                    </div>
                )}

                {!cargando && pagina < ultima && (
                    <div className="mt-6 text-center">
                        <button
                            type="button"
                            onClick={() => setPagina((p) => p + 1)}
                            className="rounded-lg border border-[#459361] px-6 py-2.5 text-sm font-semibold text-[#459361] hover:bg-[#459361] hover:text-white"
                        >
                            Ver más comercios
                        </button>
                    </div>
                )}
            </section>
        </div>
    );
}
