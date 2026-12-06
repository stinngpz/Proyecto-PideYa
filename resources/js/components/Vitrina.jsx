import { useEffect, useRef, useState } from 'react';
import { http, dinero, costoDelivery } from '../lib/pideya';
import ProductoModal from './ProductoModal';
import MapaSucursales from '../mapas/MapaSucursales';

function Dato({ etiqueta, children }) {
    return (
        <div className="text-center">
            <p className="text-base font-bold text-gray-900 dark:text-white">{children}</p>
            <p className="text-xs text-gray-500 dark:text-gray-400">{etiqueta}</p>
        </div>
    );
}

function TarjetaProducto({ p, onAbrir }) {
    return (
        <button
            type="button"
            onClick={() => onAbrir(p.id)}
            disabled={!p.disponible}
            className="group flex w-full items-stretch gap-4 rounded-2xl border border-gray-200 bg-white p-3 text-left shadow-sm transition duration-300 hover:-translate-y-0.5 hover:border-[#459361]/50 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:translate-y-0 disabled:hover:shadow-sm dark:border-gray-800 dark:bg-gray-900"
        >
            <div className="flex min-w-0 flex-1 flex-col">
                <h3 className="font-semibold text-gray-900 transition group-hover:text-[#459361] dark:text-white">{p.nombre}</h3>
                {p.descripcion && <p className="mt-1 line-clamp-2 text-sm text-gray-500 dark:text-gray-400">{p.descripcion}</p>}
                <div className="mt-auto flex flex-wrap items-center gap-2 pt-2">
                    <span className="text-base font-bold text-[#022c22] dark:text-[#76BB20]">{dinero(p.precio)}</span>
                    {!p.disponible && <span className="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-600 dark:bg-gray-800 dark:text-gray-300">Agotado</span>}
                    {p.disponible && p.oferta && <span className="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-bold text-gray-900">{p.oferta}</span>}
                    {p.disponible && p.personalizable && <span className="rounded-full bg-[#76BB20]/15 px-2 py-0.5 text-xs font-semibold text-[#2f6b3f] dark:text-[#76BB20]">Personalizable</span>}
                </div>
            </div>
            <div className="relative size-28 shrink-0">
                {p.foto ? (
                    <img src={p.foto} alt="" loading="lazy" className="size-full rounded-xl bg-gray-50 object-cover dark:bg-gray-800" />
                ) : (
                    <div className="flex size-full items-center justify-center rounded-xl bg-[#F0E7E2] text-2xl font-bold text-[#022c22]/60 dark:bg-gray-800" aria-hidden="true">
                        {p.nombre.charAt(0)}
                    </div>
                )}
                {p.disponible && (
                    <span className="absolute -right-1 -bottom-1 flex size-8 items-center justify-center rounded-full bg-[#459361] text-white shadow-md ring-2 ring-white transition group-hover:scale-110 dark:ring-gray-900" aria-hidden="true">
                        <svg className="size-4" fill="none" stroke="currentColor" strokeWidth="2.5" viewBox="0 0 24 24">
                            <path strokeLinecap="round" d="M12 5v14M5 12h14" />
                        </svg>
                    </span>
                )}
            </div>
        </button>
    );
}

export default function Vitrina({ comercioId, rol = null }) {
    const [comercio, setComercio] = useState(null);
    const [menu, setMenu] = useState(null);
    const [error, setError] = useState(null);
    const [abierto, setAbierto] = useState(null); // id del producto en el modal
    const [aviso, setAviso] = useState(null);
    const [activa, setActiva] = useState(null);
    const secciones = useRef({});

    useEffect(() => {
        Promise.all([http.get(`/api/comercios/${comercioId}`), http.get(`/api/comercios/${comercioId}/menu`)])
            .then(([c, m]) => {
                setComercio(c.data);
                setMenu(m.data.categorias);
                setActiva(m.data.categorias[0]?.id ?? null);
            })
            .catch(() => setError('No pudimos cargar este comercio.'));
    }, [comercioId]);

    // Resalta la categoría que se está viendo
    useEffect(() => {
        if (!menu) return;
        const obs = new IntersectionObserver(
            (entradas) => {
                const visible = entradas.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top)[0];
                if (visible) setActiva(Number(visible.target.dataset.cat));
            },
            { rootMargin: '-120px 0px -60% 0px' },
        );
        Object.values(secciones.current).forEach((el) => el && obs.observe(el));
        return () => obs.disconnect();
    }, [menu]);

    useEffect(() => {
        if (!aviso) return;
        const t = setTimeout(() => setAviso(null), 3500);
        return () => clearTimeout(t);
    }, [aviso]);

    const irA = (id) => secciones.current[id]?.scrollIntoView({ behavior: 'smooth', block: 'start' });

    if (error) {
        return (
            <div role="alert" className="rounded-2xl border border-red-200 bg-red-50 p-8 text-center text-red-700 dark:border-red-900 dark:bg-red-950 dark:text-red-300">
                {error} <a href="/cliente" className="font-semibold underline">Volver al inicio</a>
            </div>
        );
    }

    if (!comercio || !menu) {
        return <div className="animate-pulse space-y-4"><div className="h-56 rounded-3xl bg-gray-200 dark:bg-gray-800" /><div className="h-24 rounded-2xl bg-gray-200 dark:bg-gray-800" /></div>;
    }

    return (
        <div className="space-y-6">
            <a href="/cliente" className="inline-flex items-center gap-1 text-sm font-semibold text-[#459361] hover:underline">← Todos los comercios</a>

            <header className="overflow-hidden rounded-3xl border border-gray-200 bg-white dark:border-gray-800 dark:bg-gray-900">
                <div className="relative h-44 bg-gradient-to-br from-[#022c22] to-[#459361] md:h-60">
                    {comercio.banner && <img src={comercio.banner} alt="" className="size-full object-cover" />}
                    <div className="pointer-events-none absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-black/35 to-transparent" />
                </div>

                <div className="relative px-5 pb-5 md:px-8">
                    <div className="-mt-12 flex size-24 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-[#F0E7E2] text-3xl font-bold text-[#022c22] shadow-lg dark:border-gray-900">
                        {comercio.logo ? <img src={comercio.logo} alt={`Logo de ${comercio.nombre}`} className="size-full object-cover" /> : comercio.nombre.charAt(0)}
                    </div>

                    <div className="mt-3 flex flex-wrap items-start justify-between gap-4">
                        <div className="min-w-0">
                            <h1 className="text-2xl font-bold text-gray-900 dark:text-white">{comercio.nombre}</h1>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                                {[comercio.tipo, ...comercio.especialidades].filter(Boolean).join(' · ')}
                            </p>
                            {comercio.descripcion && <p className="mt-2 max-w-2xl text-sm text-gray-600 dark:text-gray-300">{comercio.descripcion}</p>}
                            <p className={`mt-3 inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs font-semibold ${comercio.abierto ? 'bg-green-100 text-green-800 dark:bg-green-950 dark:text-green-300' : 'bg-gray-200 text-gray-700 dark:bg-gray-800 dark:text-gray-300'}`}>
                                <span className={`size-2 rounded-full ${comercio.abierto ? 'bg-green-600' : 'bg-gray-500'}`} />
                                {comercio.abierto ? 'Abierto ahora' : 'Cerrado ahora'}
                                {comercio.horario_hoy && <span className="font-normal">· Hoy {comercio.horario_hoy}</span>}
                            </p>
                        </div>

                        <div className="flex divide-x divide-[#022c22]/10 rounded-2xl bg-[#F0E7E2]/70 py-3 dark:divide-white/10 dark:bg-gray-800 [&>*]:px-5">
                            <Dato etiqueta="Calificación">
                                <span className="text-amber-500">★</span> {comercio.calificacion > 0 ? comercio.calificacion.toFixed(1) : 'Nuevo'}
                            </Dato>
                            <Dato etiqueta="Tiempo promedio">{comercio.tiempo_promedio_min} min</Dato>
                            <Dato etiqueta="Delivery">{costoDelivery(comercio.costo_delivery)}</Dato>
                        </div>
                    </div>
                </div>
            </header>

            {comercio.ofertas?.length > 0 && (
                <section aria-label="Ofertas de este comercio" className="-mx-1 flex gap-3 overflow-x-auto px-1 pb-1 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
                    {comercio.ofertas.map((o) => (
                        <div key={o.id} className="flex shrink-0 items-center gap-3 rounded-2xl border-2 border-dashed border-amber-300 bg-amber-50 py-2.5 pr-4 pl-2.5 dark:border-amber-500/40 dark:bg-amber-500/10">
                            <span className="rounded-xl bg-amber-400 px-3 py-2 text-sm font-black whitespace-nowrap text-gray-900">{o.etiqueta}</span>
                            <div className="text-sm">
                                <p className="font-semibold text-gray-900 dark:text-white">
                                    {o.codigo || o.productos.length === 0 ? 'En todo el menú' : `En ${o.productos.length} ${o.productos.length === 1 ? 'producto marcado' : 'productos marcados'}`}
                                </p>
                                <p className="text-xs text-gray-600 dark:text-gray-400">
                                    {o.minimo > 0 ? `Compra mínima ${dinero(o.minimo)}` : 'Sin compra mínima'} · hasta el {o.hasta}
                                </p>
                                {o.codigo && (
                                    <p className="mt-0.5 text-xs text-gray-700 dark:text-gray-300">
                                        Usa el código <span className="font-bold tracking-wider text-gray-900 dark:text-white">{o.codigo}</span> en el checkout
                                    </p>
                                )}
                            </div>
                        </div>
                    ))}
                </section>
            )}

            {menu.length === 0 ? (
                <p className="rounded-2xl border border-dashed border-gray-300 p-10 text-center text-gray-500 dark:border-gray-700">Este comercio todavía no tiene productos en su menú.</p>
            ) : (
                <div className="grid gap-6 lg:grid-cols-[220px_1fr]">
                    <nav aria-label="Categorías del menú" className="min-w-0 lg:sticky lg:top-20 lg:self-start">
                        <ul className="flex gap-2 overflow-x-auto pb-1 [scrollbar-width:none] lg:flex-col lg:gap-1 lg:overflow-visible [&::-webkit-scrollbar]:hidden">
                            {menu.map((c) => (
                                <li key={c.id} className="shrink-0">
                                    <button
                                        type="button"
                                        onClick={() => irA(c.id)}
                                        aria-current={activa === c.id ? 'true' : undefined}
                                        className={`w-full rounded-full px-4 py-2 text-left text-sm font-medium transition lg:rounded-xl ${
                                            activa === c.id ? 'bg-[#022c22] text-white dark:bg-[#459361]' : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800'
                                        }`}
                                    >
                                        {c.nombre} <span className="opacity-60">({c.productos.length})</span>
                                    </button>
                                </li>
                            ))}
                        </ul>
                    </nav>

                    <div className="min-w-0 space-y-10">
                        {menu.map((c) => (
                            <section key={c.id} data-cat={c.id} ref={(el) => (secciones.current[c.id] = el)} className="scroll-mt-24" aria-labelledby={`cat-${c.id}`}>
                                <h2 id={`cat-${c.id}`} className="mb-4 flex items-center gap-3 text-xl font-bold text-gray-900 dark:text-white">
                                    {c.nombre}
                                    <span className="h-px flex-1 bg-gray-200 dark:bg-gray-800" aria-hidden="true" />
                                </h2>
                                <div className="grid gap-3 xl:grid-cols-2">
                                    {c.productos.map((p) => <TarjetaProducto key={p.id} p={p} onAbrir={setAbierto} />)}
                                </div>
                            </section>
                        ))}
                    </div>
                </div>
            )}

            {comercio.sucursales?.length > 0 && (
                <section aria-labelledby="titulo-sucursales" className="space-y-3">
                    <h2 id="titulo-sucursales" className="flex items-center gap-3 text-xl font-bold text-gray-900 dark:text-white">
                        {comercio.sucursales.length === 1 ? 'Nuestra sucursal' : `Nuestras ${comercio.sucursales.length} sucursales`}
                        <span className="h-px flex-1 bg-gray-200 dark:bg-gray-800" aria-hidden="true" />
                    </h2>
                    <p className="text-sm text-gray-500 dark:text-gray-400">Tu pedido sale de la sucursal más cercana a tu dirección.</p>
                    <MapaSucursales sucursales={comercio.sucursales} />
                </section>
            )}

            {abierto && (
                <ProductoModal
                    comercioId={comercio.id}
                    productoId={abierto}
                    comercioAbierto={comercio.abierto}
                    esRestaurante={comercio.es_restaurante}
                    rol={rol}
                    onClose={() => setAbierto(null)}
                    onAgregado={setAviso}
                />
            )}

            {aviso && (
                <div role="status" className="fixed bottom-6 left-1/2 z-[110] -translate-x-1/2 rounded-full bg-[#022c22] px-5 py-3 text-sm font-semibold text-white shadow-lg">
                    {aviso}
                </div>
            )}
        </div>
    );
}
