import { useEffect, useMemo, useRef, useState } from 'react';
import { http, dinero, mensajeError, avisarCarrito } from '../lib/pideya';

const MAX_NOTAS = 255;

// Modal de personalización: opciones obligatorias (ej. término de cocción),
// ingredientes extra, notas para cocina y cantidad, con el total en vivo.
export default function ProductoModal({ comercioId, productoId, comercioAbierto = true, rol, onClose, onAgregado }) {
    const [producto, setProducto] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [errorCarga, setErrorCarga] = useState(null);

    const [elegidas, setElegidas] = useState({}); // { [idGrupo]: [idOpcion, ...] }
    const [notas, setNotas] = useState('');
    const [cantidad, setCantidad] = useState(1);

    const [enviando, setEnviando] = useState(false);
    const [error, setError] = useState(null);
    const [conflicto, setConflicto] = useState(null); // mensaje cuando el carrito es de otro comercio

    const cerrar = useRef(null);
    const alCerrar = useRef(onClose);
    alCerrar.current = onClose;

    useEffect(() => {
        http.get(`/api/comercios/${comercioId}/productos/${productoId}`)
            .then((r) => setProducto(r.data))
            .catch(() => setErrorCarga('No pudimos cargar este producto.'))
            .finally(() => setCargando(false));
    }, [comercioId, productoId]);

    // Escape cierra, el fondo no se desplaza y el foco entra al modal
    useEffect(() => {
        const alTeclear = (e) => e.key === 'Escape' && alCerrar.current();
        document.addEventListener('keydown', alTeclear);
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        cerrar.current?.focus();
        return () => {
            document.removeEventListener('keydown', alTeclear);
            document.body.style.overflow = overflow;
        };
    }, []);

    const grupos = producto?.grupos ?? [];

    const ids = useMemo(() => Object.values(elegidas).flat(), [elegidas]);

    const precioOpciones = useMemo(
        () => grupos.flatMap((g) => g.opciones).filter((o) => ids.includes(o.id)).reduce((s, o) => s + o.precio, 0),
        [grupos, ids],
    );
    const unitario = (producto?.precio ?? 0) + precioOpciones;
    const total = unitario * cantidad;

    // Grupos obligatorios que todavía no tienen elección
    const faltantes = grupos.filter((g) => g.obligatorio && !(elegidas[g.id]?.length > 0));

    const elegir = (g, opcion) => {
        setError(null);
        setElegidas((prev) => {
            const actuales = prev[g.id] ?? [];

            if (g.tipo === 'unica') {
                return { ...prev, [g.id]: [opcion.id] };
            }
            if (actuales.includes(opcion.id)) {
                return { ...prev, [g.id]: actuales.filter((i) => i !== opcion.id) };
            }
            if (actuales.length >= g.max) return prev;
            return { ...prev, [g.id]: [...actuales, opcion.id] };
        });
    };

    const agregar = async (reemplazar = false) => {
        if (faltantes.length || enviando || !comercioAbierto) return;
        setEnviando(true);
        setError(null);

        try {
            const { data } = await http.post('/carrito/items', {
                id_comercio_producto: producto.id,
                cantidad,
                notas: notas.trim() || null,
                opciones: ids,
                reemplazar: reemplazar || undefined,
            });
            avisarCarrito(data.carrito?.cantidad ?? 0);
            onAgregado?.(`${cantidad} × ${producto.nombre} agregado al carrito.`);
            onClose();
        } catch (e) {
            const estado = e.response?.status;
            if (estado === 401) {
                window.location.href = '/login';
                return;
            }
            if (estado === 409 && e.response.data?.reemplazar) {
                setConflicto(e.response.data.message);
            } else if (estado === 403) {
                setError('Inicia sesión con una cuenta de cliente para hacer pedidos.');
            } else {
                setError(mensajeError(e));
            }
        } finally {
            setEnviando(false);
        }
    };

    const puedePedir = rol === 'cliente';
    const deshabilitado = !comercioAbierto || !producto?.disponible || faltantes.length > 0 || enviando;

    return (
        <div className="fixed inset-0 z-[100] flex items-end justify-center sm:items-center" role="presentation">
            <div className="absolute inset-0 bg-black/60" onClick={onClose} aria-hidden="true" />

            <div
                role="dialog"
                aria-modal="true"
                aria-labelledby="producto-titulo"
                className="relative flex max-h-[92vh] w-full flex-col overflow-hidden rounded-t-3xl bg-white shadow-2xl sm:max-w-lg sm:rounded-3xl dark:bg-gray-900"
            >
                <button
                    ref={cerrar}
                    type="button"
                    onClick={onClose}
                    aria-label="Cerrar"
                    className="absolute top-3 right-3 z-10 flex size-9 items-center justify-center rounded-full bg-white/90 text-gray-700 shadow hover:bg-white dark:bg-gray-800 dark:text-gray-200"
                >
                    <svg className="size-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path strokeLinecap="round" d="M6 6l12 12M18 6 6 18" />
                    </svg>
                </button>

                {cargando && <div className="p-10 text-center text-sm text-gray-500">Cargando...</div>}
                {errorCarga && <div role="alert" className="p-10 text-center text-sm text-red-600">{errorCarga}</div>}

                {producto && (
                    <>
                        <div className="flex-1 overflow-y-auto">
                            {producto.foto && <img src={producto.foto} alt="" className="h-48 w-full object-cover" />}

                            <div className="space-y-6 p-5">
                                <div>
                                    <h2 id="producto-titulo" className="pr-10 text-xl font-bold text-gray-900 dark:text-white">{producto.nombre}</h2>
                                    {producto.descripcion && <p className="mt-1 text-sm text-gray-600 dark:text-gray-400">{producto.descripcion}</p>}
                                    <p className="mt-2 font-semibold text-[#459361]">{dinero(producto.precio)}</p>
                                </div>

                                {!comercioAbierto && (
                                    <p role="alert" className="rounded-xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                        Este comercio está cerrado en este momento. Puedes ver el menú, pero no agregar productos.
                                    </p>
                                )}

                                {!producto.disponible && (
                                    <p role="alert" className="rounded-xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950 dark:text-amber-200">
                                        Este producto está agotado por ahora.
                                    </p>
                                )}

                                {grupos.map((g) => {
                                    const marcadas = elegidas[g.id] ?? [];
                                    return (
                                        <fieldset key={g.id}>
                                            <legend className="flex w-full items-center justify-between gap-2">
                                                <span className="font-semibold text-gray-900 dark:text-white">{g.nombre}</span>
                                                <span className={`rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                    g.obligatorio ? 'bg-[#022c22] text-white' : 'bg-gray-100 text-gray-600 dark:bg-gray-800 dark:text-gray-300'
                                                }`}>
                                                    {g.obligatorio ? 'Obligatorio' : 'Opcional'}
                                                </span>
                                            </legend>
                                            <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                                {g.tipo === 'unica' ? 'Elige 1 opción' : `Elige hasta ${g.max} (${marcadas.length}/${g.max})`}
                                            </p>

                                            <div className="mt-2 divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-gray-800 dark:border-gray-800">
                                                {g.opciones.map((o) => {
                                                    const activa = marcadas.includes(o.id);
                                                    const lleno = g.tipo === 'multiple' && !activa && marcadas.length >= g.max;
                                                    return (
                                                        <label key={o.id} className={`flex items-center gap-3 px-3 py-2.5 ${lleno ? 'cursor-not-allowed opacity-50' : 'cursor-pointer'}`}>
                                                            <input
                                                                type={g.tipo === 'unica' ? 'radio' : 'checkbox'}
                                                                name={`grupo-${g.id}`}
                                                                checked={activa}
                                                                disabled={lleno}
                                                                onChange={() => elegir(g, o)}
                                                                className="size-4 accent-[#459361]"
                                                            />
                                                            <span className="flex-1 text-sm text-gray-800 dark:text-gray-200">{o.nombre}</span>
                                                            {o.precio > 0 && <span className="text-sm text-gray-500 dark:text-gray-400">+ {dinero(o.precio)}</span>}
                                                        </label>
                                                    );
                                                })}
                                            </div>
                                        </fieldset>
                                    );
                                })}

                                <div>
                                    <label htmlFor="notas-cocina" className="font-semibold text-gray-900 dark:text-white">Notas para cocina</label>
                                    <textarea
                                        id="notas-cocina"
                                        value={notas}
                                        maxLength={MAX_NOTAS}
                                        onChange={(e) => setNotas(e.target.value)}
                                        rows={3}
                                        placeholder="Ej. sin cebolla, salsa aparte..."
                                        className="mt-2 w-full rounded-xl border border-gray-300 bg-white p-3 text-sm text-gray-800 outline-none focus:border-[#459361] focus:ring-2 focus:ring-[#76BB20]/30 dark:border-gray-700 dark:bg-gray-900 dark:text-white/90"
                                    />
                                    <p className="mt-1 text-right text-xs text-gray-400">{notas.length}/{MAX_NOTAS}</p>
                                </div>
                            </div>
                        </div>

                        <div className="space-y-3 border-t border-gray-200 bg-white p-4 dark:border-gray-800 dark:bg-gray-900">
                            {conflicto && (
                                <div role="alert" className="rounded-xl bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-100">
                                    <p>{conflicto}</p>
                                    <div className="mt-2 flex gap-2">
                                        <button type="button" onClick={() => { setConflicto(null); agregar(true); }} className="rounded-lg bg-[#022c22] px-3 py-1.5 text-xs font-semibold text-white">
                                            Vaciar y agregar
                                        </button>
                                        <button type="button" onClick={() => setConflicto(null)} className="rounded-lg border border-amber-300 px-3 py-1.5 text-xs font-semibold">
                                            Cancelar
                                        </button>
                                    </div>
                                </div>
                            )}

                            {error && <p role="alert" className="text-sm text-red-600 dark:text-red-400">{error}</p>}

                            {puedePedir && faltantes.length > 0 && (
                                <p className="text-xs text-gray-500 dark:text-gray-400">Falta elegir: {faltantes.map((g) => g.nombre).join(', ')}</p>
                            )}

                            <div className="flex items-center gap-3">
                                <div className="flex items-center rounded-xl border border-gray-300 dark:border-gray-700">
                                    <button type="button" aria-label="Menos" onClick={() => setCantidad((c) => Math.max(1, c - 1))} disabled={cantidad <= 1} className="size-11 text-lg font-semibold text-gray-700 disabled:opacity-30 dark:text-gray-200">−</button>
                                    <span className="w-8 text-center font-semibold text-gray-900 dark:text-white" aria-live="polite">{cantidad}</span>
                                    <button type="button" aria-label="Más" onClick={() => setCantidad((c) => Math.min(50, c + 1))} disabled={cantidad >= 50} className="size-11 text-lg font-semibold text-gray-700 disabled:opacity-30 dark:text-gray-200">+</button>
                                </div>

                                {rol === null || rol === undefined ? (
                                    <a href="/login" className="flex h-11 flex-1 items-center justify-center rounded-xl bg-[#459361] px-4 text-sm font-semibold text-white hover:bg-[#3a7f53]">
                                        Inicia sesión para pedir
                                    </a>
                                ) : (
                                    <button
                                        type="button"
                                        onClick={() => agregar()}
                                        disabled={!puedePedir || deshabilitado}
                                        className="flex h-11 flex-1 items-center justify-between rounded-xl bg-[#459361] px-4 text-sm font-semibold text-white hover:bg-[#3a7f53] disabled:cursor-not-allowed disabled:opacity-50"
                                    >
                                        <span>{enviando ? 'Agregando...' : !puedePedir ? 'Solo para clientes' : !comercioAbierto ? 'Comercio cerrado' : 'Agregar al carrito'}</span>
                                        <span>{dinero(total)}</span>
                                    </button>
                                )}
                            </div>
                        </div>
                    </>
                )}
            </div>
        </div>
    );
}
