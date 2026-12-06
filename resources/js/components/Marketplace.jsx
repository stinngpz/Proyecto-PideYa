import { useEffect, useRef, useState } from 'react';
import { http, useDebounced, costoDelivery, dinero } from '../lib/pideya';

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

function Selector({ etiqueta, className = '', children, ...props }) {
    return (
        <label className={`block ${className}`}>
            <span className="mb-1.5 block text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">{etiqueta}</span>
            <span className="relative block">
                <select
                    {...props}
                    className="h-11 w-full cursor-pointer appearance-none rounded-xl border border-gray-200 bg-gray-50 pr-9 pl-3.5 text-sm font-medium text-gray-700 outline-none transition hover:border-[#459361]/60 focus:border-[#459361] focus:bg-white focus:ring-4 focus:ring-[#76BB20]/20 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400 dark:border-gray-700 dark:bg-gray-800 dark:text-white/90 dark:focus:bg-gray-800 dark:disabled:bg-gray-800/60"
                >
                    {children}
                </select>
                <svg className="pointer-events-none absolute top-1/2 right-3 size-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path strokeLinecap="round" strokeLinejoin="round" d="m6 9 6 6 6-6" />
                </svg>
            </span>
        </label>
    );
}

function Chip({ activo, onClick, children }) {
    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={activo}
            className={`shrink-0 rounded-full border px-4 py-1.5 text-sm font-medium transition ${
                activo
                    ? 'border-[#022c22] bg-[#022c22] text-white shadow-sm dark:border-[#459361] dark:bg-[#459361]'
                    : 'border-gray-200 bg-white text-gray-700 hover:border-[#459361] hover:text-[#459361] dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300'
            }`}
        >
            {children}
        </button>
    );
}

// Íconos de respaldo cuando una categoría no tiene foto en public/img/categorias/{icono}.jpg
const ICONOS_CATEGORIA = {
    todo: 'M4 4h6v6H4V4Zm10 0h6v6h-6V4ZM4 14h6v6H4v-6Zm10 0h6v6h-6v-6Z',
    mascotas: 'M8.5 13.5c-2 1.2-3 3-2.5 4.5.5 1.4 2 2 3.5 1.5l2.5-.8 2.5.8c1.5.5 3-.1 3.5-1.5.5-1.5-.5-3.3-2.5-4.5-1.1-.7-2.3-1-3.5-1s-2.4.3-3.5 1ZM6 10a1.8 2.2 0 1 0 0 .01M10 6.5a1.8 2.2 0 1 0 0 .01M14 6.5a1.8 2.2 0 1 0 0 .01M18 10a1.8 2.2 0 1 0 0 .01',
    tienda: 'M5 8h14l-1 12H6L5 8Zm4 0V6a3 3 0 0 1 6 0v2',
};

function TarjetaCategoria({ nombre, icono, activo, onClick }) {
    const [sinFoto, setSinFoto] = useState(icono === 'todo');

    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={activo}
            className={`group flex w-32 shrink-0 flex-col items-center rounded-2xl p-3 text-center transition duration-300 hover:-translate-y-0.5 ${
                activo
                    ? 'bg-[#459361]/10 ring-2 ring-[#459361] dark:bg-[#459361]/20'
                    : 'bg-gray-100 hover:bg-gray-200/70 dark:bg-gray-800 dark:hover:bg-gray-700'
            }`}
        >
            <span className="flex h-20 w-full items-center justify-center">
                {sinFoto ? (
                    <span className="flex size-16 items-center justify-center rounded-full bg-white text-[#459361] shadow-sm dark:bg-gray-900">
                        <svg className="size-8" fill="none" stroke="currentColor" strokeWidth="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d={ICONOS_CATEGORIA[icono] ?? ICONOS_CATEGORIA.tienda} />
                        </svg>
                    </span>
                ) : (
                    <img
                        src={`/img/categorias/${icono}.jpg`}
                        alt=""
                        loading="lazy"
                        onError={() => setSinFoto(true)}
                        className="max-h-full max-w-full object-contain mix-blend-multiply transition duration-300 group-hover:scale-110 dark:rounded-xl dark:bg-white dark:p-1 dark:mix-blend-normal"
                    />
                )}
            </span>
            <span className={`mt-2 text-sm font-semibold ${activo ? 'text-[#022c22] dark:text-white' : 'text-gray-800 dark:text-gray-200'}`}>{nombre}</span>
        </button>
    );
}

// Oferta con forma de cupón recortable: el talón con el descuento y el resto con el comercio
function CuponOferta({ o }) {
    const [numero, ...resto] = o.etiqueta.split(' ');
    const href = o.comercio ? `/cliente/comercios/${o.comercio.id}` : undefined;

    return (
        <a
            href={href}
            className="group relative flex w-80 shrink-0 overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900"
        >
            {/* Talón */}
            <div className="relative flex w-28 shrink-0 flex-col items-center justify-center bg-gradient-to-br from-[#022c22] to-[#459361] px-2 text-white">
                <span className="text-3xl leading-none font-black">{numero}</span>
                <span className="mt-1 text-xs font-bold tracking-widest text-[#76BB20] uppercase">{resto.join(' ')}</span>
                {o.foto && (
                    <img src={o.foto} alt="" loading="lazy" className="mt-2 size-12 rounded-full border-2 border-white/40 bg-white object-cover transition duration-500 group-hover:rotate-6" />
                )}
            </div>

            {/* Perforación entre el talón y el cupón */}
            <div className="relative w-0 border-l-2 border-dashed border-gray-200 dark:border-gray-700" aria-hidden="true">
                <span className="absolute -top-2 -left-2 size-4 rounded-full bg-white ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800" />
                <span className="absolute -bottom-2 -left-2 size-4 rounded-full bg-white ring-1 ring-gray-200 dark:bg-gray-900 dark:ring-gray-800" />
            </div>

            <div className="flex min-w-0 flex-1 flex-col p-4">
                <div className="flex items-center gap-2">
                    {o.comercio?.logo ? (
                        <img src={o.comercio.logo} alt="" className="size-8 shrink-0 rounded-lg object-cover" />
                    ) : (
                        <span className="flex size-8 shrink-0 items-center justify-center rounded-lg bg-[#F0E7E2] text-sm font-bold text-[#022c22]">P</span>
                    )}
                    <div className="min-w-0">
                        <p className="truncate text-sm font-bold text-gray-900 group-hover:text-[#459361] dark:text-white">{o.comercio?.nombre ?? 'En todos los comercios'}</p>
                        {o.comercio?.tipo && <p className="truncate text-xs text-gray-500 dark:text-gray-400">{o.comercio.tipo}</p>}
                    </div>
                </div>
                <p className="mt-2 line-clamp-2 text-sm text-gray-600 dark:text-gray-300">{o.nombre}</p>
                {o.codigo && (
                    <p className="mt-2 inline-flex w-fit items-center gap-1.5 rounded-lg border border-dashed border-[#459361] bg-[#459361]/5 px-2 py-0.5 text-xs text-gray-600 dark:text-gray-300">
                        Código <span className="font-bold tracking-wider text-[#022c22] dark:text-[#76BB20]">{o.codigo}</span>
                    </p>
                )}
                <p className="mt-auto pt-2 text-xs text-gray-500 dark:text-gray-400">
                    {o.minimo > 0 ? `Mín. ${dinero(o.minimo)}` : 'Sin mínimo'} · hasta el {o.hasta}
                </p>
            </div>
        </a>
    );
}

function TarjetaComercio({ c }) {
    const gratis = Number(c.costo_delivery) === 0;

    return (
        <a
            href={`/cliente/comercios/${c.id}`}
            className={`group block overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition duration-300 hover:-translate-y-1 hover:border-[#459361]/40 hover:shadow-lg dark:border-gray-800 dark:bg-gray-900 ${
                c.abierto ? '' : 'opacity-75'
            }`}
        >
            <div className="relative h-36 bg-gradient-to-br from-[#022c22] to-[#459361]">
                <div className="size-full overflow-hidden">
                    {c.banner && <img src={c.banner} alt="" loading="lazy" className="size-full object-cover transition duration-500 group-hover:scale-105" />}
                </div>
                {!c.oferta && c.cupon && (
                    <span className="absolute top-2 right-2 rounded-full border-2 border-dashed border-amber-400 bg-gray-900/80 px-2.5 py-0.5 text-xs font-bold text-amber-300 shadow-sm">
                        Cupón {c.cupon}
                    </span>
                )}
                {c.oferta && (
                    <span className="absolute top-2 right-2 inline-flex items-center gap-1 rounded-full bg-amber-400 px-2.5 py-0.5 text-xs font-bold text-gray-900 shadow-sm">
                        <svg className="size-3.5" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="M3 12V4h8l10 10-8 8L3 12Zm5-4h.01" />
                        </svg>
                        {c.oferta}
                    </span>
                )}
                <div className="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-black/40 to-transparent" />

                <div className="absolute top-2 left-2 flex gap-1.5">
                    {!c.abierto && <span className="rounded-full bg-gray-900/85 px-2.5 py-0.5 text-xs font-semibold text-white">Cerrado</span>}
                    {gratis && <span className="rounded-full bg-[#76BB20] px-2.5 py-0.5 text-xs font-bold text-[#022c22]">Envío gratis</span>}
                </div>

                <span className="absolute -bottom-7 left-4 flex size-16 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-[#F0E7E2] text-xl font-bold text-[#022c22] shadow-md dark:border-gray-900">
                    {c.logo ? <img src={c.logo} alt="" className="size-full object-cover" /> : c.nombre.charAt(0)}
                </span>
            </div>

            <div className="px-4 pt-9 pb-4">
                <div className="flex items-start justify-between gap-2">
                    <h3 className="font-semibold text-gray-900 transition group-hover:text-[#459361] dark:text-white">{c.nombre}</h3>
                    <span className="flex shrink-0 items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-bold text-amber-700 dark:bg-amber-500/10 dark:text-amber-400">
                        <span aria-hidden="true">★</span>
                        {c.calificacion > 0 ? c.calificacion.toFixed(1) : 'Nuevo'}
                    </span>
                </div>
                <p className="mt-0.5 truncate text-sm text-gray-500 dark:text-gray-400">
                    {c.especialidades.length ? c.especialidades.join(' · ') : c.tipo}
                </p>
                <div className="mt-3 flex flex-wrap items-center gap-2 text-xs font-medium text-gray-600 dark:text-gray-300">
                    <span className="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 dark:bg-gray-800">
                        <svg className="size-3.5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="12" cy="12" r="9" />
                            <path strokeLinecap="round" d="M12 7v5l3 2" />
                        </svg>
                        {c.tiempo_promedio_min} min
                    </span>
                    <span className={`inline-flex items-center gap-1 rounded-full px-2.5 py-1 ${gratis ? 'bg-[#76BB20]/15 font-semibold text-[#2f6b3f] dark:text-[#76BB20]' : 'bg-gray-100 dark:bg-gray-800'}`}>
                        <svg className="size-3.5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                            <circle cx="6" cy="17" r="3" />
                            <circle cx="18" cy="17" r="3" />
                            <path strokeLinecap="round" strokeLinejoin="round" d="M9 17h6l-3-7H8m7 0h3l3 7" />
                        </svg>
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
            <div className="h-36 bg-gray-200 dark:bg-gray-800" />
            <div className="space-y-2 p-4 pt-9">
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
    const [ofertas, setOfertas] = useState([]);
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
    const [sugerencias, setSugerencias] = useState(null);

    const q = useDebounced(buscar.trim(), 300);
    const cancelar = useRef(null);
    const inputBusqueda = useRef(null);
    const [filtrosAbiertos, setFiltrosAbiertos] = useState(false);

    useEffect(() => {
        const alTeclear = (e) => {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                inputBusqueda.current?.focus();
            }
        };
        window.addEventListener('keydown', alTeclear);
        return () => window.removeEventListener('keydown', alTeclear);
    }, []);

    useEffect(() => {
        http.get('/api/ciudades').then((r) => setCiudades(r.data)).catch(() => {});
        http.get('/api/tipos-comercio').then((r) => setTipos(r.data)).catch(() => {});
        http.get('/api/ofertas').then((r) => setOfertas(r.data)).catch(() => {});
        http.get('/api/especialidades').then((r) => setEspecialidades(r.data)).catch(() => {});
    }, []);

    useEffect(() => {
        localStorage.setItem('pideya.ubicacion', JSON.stringify({ ciudad, zona }));
    }, [ciudad, zona]);

    const zonas = ciudades.find((c) => String(c.id_ciudad) === String(ciudad))?.zonas ?? [];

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
                setSugerencias(r.data.sugerencias ?? null);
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

    const esRestaurante = /restaurante/i.test(tipos.find((t) => String(t.id_tipo_comercio) === String(tipo))?.nombre ?? '');
    const cambiarTipo = (valor) => {
        setTipo(valor);
        setEspecialidad('');
    };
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
        <div className="space-y-6">
            {/* Buscador, flotando sobre la portada */}
            <section
                aria-label="Buscar comercios"
                className="relative z-10 mx-auto -mt-24 w-full max-w-3xl rounded-3xl border border-gray-200 bg-white p-3 shadow-xl shadow-black/10 md:p-4 dark:border-gray-800 dark:bg-gray-900"
            >
                {/* Buscador principal */}
                <label className="relative block">
                    <span className="sr-only">Buscar comercio o producto</span>
                    <svg className="pointer-events-none absolute top-1/2 left-4 size-6 -translate-y-1/2 text-[#459361]" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                        <circle cx="11" cy="11" r="7" />
                        <path strokeLinecap="round" d="m20 20-3.5-3.5" />
                    </svg>
                    <input
                        ref={inputBusqueda}
                        type="search"
                        value={buscar}
                        onChange={(e) => setBuscar(e.target.value)}
                        placeholder="¿Qué se te antoja hoy? Busca comercios, comida o productos"
                        className="h-14 w-full rounded-2xl border border-gray-200 bg-gray-50 pr-24 pl-13 text-base text-gray-900 outline-none transition placeholder:text-gray-400 focus:border-[#459361] focus:bg-white focus:ring-4 focus:ring-[#76BB20]/20 dark:border-gray-700 dark:bg-gray-800 dark:text-white dark:placeholder:text-gray-500 dark:focus:bg-gray-800 [&::-webkit-search-cancel-button]:appearance-none"
                    />
                    {buscar ? (
                        <button
                            type="button"
                            onClick={() => {
                                setBuscar('');
                                inputBusqueda.current?.focus();
                            }}
                            aria-label="Borrar búsqueda"
                            className="absolute top-1/2 right-3 flex size-8 -translate-y-1/2 items-center justify-center rounded-full text-gray-500 transition hover:bg-gray-200 dark:text-gray-400 dark:hover:bg-gray-700"
                        >
                            <svg className="size-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                <path strokeLinecap="round" d="M6 6l12 12M18 6 6 18" />
                            </svg>
                        </button>
                    ) : (
                        <kbd className="pointer-events-none absolute top-1/2 right-4 hidden -translate-y-1/2 rounded-md border border-gray-300 bg-white px-2 py-0.5 text-xs font-medium text-gray-500 md:block dark:border-gray-600 dark:bg-gray-900 dark:text-gray-400">
                            Ctrl K
                        </kbd>
                    )}
                </label>
            </section>

            <div className="grid gap-6 lg:grid-cols-[16rem_minmax(0,1fr)] lg:items-start">
                {/* Filtros a la izquierda */}
                <aside aria-label="Filtros" className="lg:sticky lg:top-20">
                    <button
                        type="button"
                        onClick={() => setFiltrosAbiertos((v) => !v)}
                        aria-expanded={filtrosAbiertos}
                        className="flex w-full items-center justify-between rounded-xl border border-gray-200 bg-white px-4 py-3 text-sm font-semibold text-gray-800 shadow-sm lg:hidden dark:border-gray-800 dark:bg-gray-900 dark:text-white"
                    >
                        <span>Filtros{hayFiltros ? ' (activos)' : ''}</span>
                        <svg className={`size-4 transition ${filtrosAbiertos ? 'rotate-180' : ''}`} fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path strokeLinecap="round" strokeLinejoin="round" d="m6 9 6 6 6-6" />
                        </svg>
                    </button>

                    <div className={`${filtrosAbiertos ? 'block' : 'hidden'} mt-3 space-y-4 rounded-2xl border border-gray-200 bg-white p-4 shadow-sm lg:mt-0 lg:block dark:border-gray-800 dark:bg-gray-900`}>
                        <div className="hidden items-center justify-between lg:flex">
                            <h2 className="text-base font-semibold text-gray-900 dark:text-white">Filtros</h2>
                            {hayFiltros && (
                                <button type="button" onClick={limpiar} className="text-xs font-semibold text-[#459361] hover:underline">
                                    Limpiar
                                </button>
                            )}
                        </div>

                        <Selector etiqueta="Ordenar por" value={orden} onChange={(e) => setOrden(e.target.value)}>
                            {ORDENES.map((o) => <option key={o.v} value={o.v}>{o.t}</option>)}
                        </Selector>

                        <Selector etiqueta="Ciudad" value={ciudad} onChange={(e) => { setCiudad(e.target.value); setZona(''); }}>
                            <option value="">Todas las ciudades</option>
                            {ciudades.map((c) => (
                                <option key={c.id_ciudad} value={c.id_ciudad}>{c.nombre}</option>
                            ))}
                        </Selector>

                        <Selector etiqueta="Zona" value={zona} onChange={(e) => setZona(e.target.value)} disabled={!ciudad}>
                            <option value="">{ciudad ? 'Todas las zonas' : 'Elige una ciudad'}</option>
                            {zonas.map((z) => (
                                <option key={z.id_zona} value={z.id_zona}>{z.nombre}</option>
                            ))}
                        </Selector>

                        <Selector etiqueta="Tiempo estimado" value={tiempo} onChange={(e) => setTiempo(e.target.value)}>
                            {TIEMPOS.map((o) => <option key={o.v} value={o.v}>{o.t}</option>)}
                        </Selector>

                        <Selector etiqueta="Costo de delivery" value={costo} onChange={(e) => setCosto(e.target.value)}>
                            {COSTOS.map((o) => <option key={o.v} value={o.v}>{o.t}</option>)}
                        </Selector>

                        {hayFiltros && (
                            <button type="button" onClick={limpiar} className="w-full rounded-xl border border-[#459361] px-4 py-2 text-sm font-semibold text-[#459361] transition hover:bg-[#459361] hover:text-white lg:hidden">
                                Limpiar filtros
                            </button>
                        )}
                    </div>
                </aside>

                {/* Contenido */}
                <div className="min-w-0 space-y-8">
                    {tipos.length > 1 && (
                        <section aria-label="Categorías">
                            <h2 className="mb-3 text-xl font-bold text-gray-900 dark:text-white">¿Qué quieres pedir?</h2>
                            <div className="-mx-1 flex gap-3 overflow-x-auto px-1 pt-1 pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                                <TarjetaCategoria nombre="Todo" icono="todo" activo={tipo === ''} onClick={() => cambiarTipo('')} />
                                {tipos.map((t) => (
                                    <TarjetaCategoria
                                        key={t.id_tipo_comercio}
                                        nombre={t.nombre}
                                        icono={t.icono}
                                        activo={String(tipo) === String(t.id_tipo_comercio)}
                                        onClick={() => cambiarTipo(String(t.id_tipo_comercio))}
                                    />
                                ))}
                            </div>

                            {/* Subfiltro: solo aplica a restaurantes */}
                            {esRestaurante && especialidades.length > 0 && (
                                <div className="mt-4 rounded-2xl bg-gray-50 p-3 dark:bg-gray-800/50">
                                    <p className="mb-2 text-xs font-semibold tracking-wide text-gray-500 uppercase dark:text-gray-400">¿Qué tipo de comida?</p>
                                    <div className="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden" role="group" aria-label="Tipo de comida">
                                        <Chip activo={especialidad === ''} onClick={() => setEspecialidad('')}>Todas</Chip>
                                        {especialidades.map((e) => (
                                            <Chip key={e.id} activo={String(especialidad) === String(e.id)} onClick={() => setEspecialidad(String(e.id))}>
                                                {e.nombre}
                                            </Chip>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </section>
                    )}

            {!hayFiltros && ofertas.length > 0 && (
                <section aria-labelledby="titulo-ofertas">
                    <div className="mb-3 flex items-end justify-between gap-3">
                        <div>
                            <h2 id="titulo-ofertas" className="flex items-center gap-2 text-xl font-bold text-gray-900 dark:text-white">
                                <span className="flex size-7 items-center justify-center rounded-lg bg-amber-400 text-gray-900">
                                    <svg className="size-4" fill="none" stroke="currentColor" strokeWidth="2.2" viewBox="0 0 24 24" aria-hidden="true">
                                        <path strokeLinecap="round" strokeLinejoin="round" d="M3 12V4h8l10 10-8 8L3 12Zm5-4h.01" />
                                    </svg>
                                </span>
                                Ofertas de hoy
                            </h2>
                            <p className="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Se aplican solas al cumplir el mínimo; las que traen código, escríbelo en el checkout.</p>
                        </div>
                        <span className="shrink-0 text-sm font-semibold text-[#459361]">{ofertas.length} {ofertas.length === 1 ? 'oferta' : 'ofertas'}</span>
                    </div>
                    <div className="-mx-1 flex gap-4 overflow-x-auto px-1 pt-1 pb-3 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                        {ofertas.map((o) => <CuponOferta key={o.id} o={o} />)}
                    </div>
                </section>
            )}

            <section aria-label="Comercios" aria-live="polite">
                <div className="mb-3 flex items-center justify-between">
                    <h2 className="text-xl font-bold text-gray-900 dark:text-white">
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

                <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                    {comercios.map((c) => <TarjetaComercio key={c.id} c={c} />)}
                    {cargando && Array.from({ length: pagina === 1 ? 8 : 4 }).map((_, i) => <Esqueleto key={i} />)}
                </div>

                {!cargando && !error && comercios.length === 0 && (
                    sugerencias?.comercios?.length > 0 ? (
                        <div>
                            <h3 className="text-lg font-semibold text-gray-800 dark:text-white">
                                {buscar.trim() ? `No encontramos "${buscar.trim()}". ` : ''}
                                {sugerencias.motivo === 'parecidos' ? '¿Quisiste decir…?' : 'Estos comercios te pueden interesar'}
                            </h3>
                            {hayFiltros && (
                                <button type="button" onClick={limpiar} className="mt-1 text-sm font-semibold text-[#459361] hover:underline">
                                    Limpiar búsqueda
                                </button>
                            )}
                            <div className="mt-4 grid gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                                {sugerencias.comercios.map((c) => <TarjetaComercio key={c.id} c={c} />)}
                            </div>
                        </div>
                    ) : (
                        <div className="rounded-2xl border border-dashed border-gray-300 p-8 text-center dark:border-gray-700">
                            <p className="font-semibold text-gray-800 dark:text-white">
                                {buscar.trim() ? `No encontramos "${buscar.trim()}"` : 'No encontramos comercios con esos filtros'}
                            </p>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Revisa cómo se escribe o quita algún filtro.</p>
                            {hayFiltros && (
                                <button type="button" onClick={limpiar} className="mt-4 rounded-lg bg-[#459361] px-4 py-2 text-sm font-semibold text-white">
                                    Limpiar filtros
                                </button>
                            )}
                        </div>
                    )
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
            </div>
        </div>
    );
}