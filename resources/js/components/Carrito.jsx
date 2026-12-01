import { useCallback, useEffect, useRef, useState } from 'react';
import { http, dinero, mensajeError, avisarCarrito } from '../lib/pideya';

function Linea({ item, ocupado, onCantidad, onQuitar }) {
    return (
        <li className="flex gap-3 py-4">
            {item.foto ? (
                <img src={item.foto} alt="" className="size-16 shrink-0 rounded-xl object-cover" />
            ) : (
                <div className="flex size-16 shrink-0 items-center justify-center rounded-xl bg-[#F0E7E2] text-xl font-bold text-[#022c22]/60 dark:bg-gray-800" aria-hidden="true">
                    {item.producto?.charAt(0)}
                </div>
            )}

            <div className="min-w-0 flex-1">
                <div className="flex items-start justify-between gap-2">
                    <p className="font-semibold text-gray-900 dark:text-white">{item.producto}</p>
                    <p className="shrink-0 font-semibold text-gray-900 dark:text-white">{dinero(item.subtotal)}</p>
                </div>

                {item.opciones.length > 0 && (
                    <p className="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        {item.opciones.map((o) => (o.precio > 0 ? `${o.nombre} (+${dinero(o.precio)})` : o.nombre)).join(', ')}
                    </p>
                )}
                {item.notas && <p className="mt-0.5 text-xs text-gray-500 italic dark:text-gray-400">“{item.notas}”</p>}
                {!item.disponible && (
                    <p className="mt-1 text-xs font-semibold text-red-600 dark:text-red-400">Ya no está disponible. Quítalo para continuar.</p>
                )}

                <div className="mt-2 flex items-center justify-between gap-2">
                    <div className="flex items-center rounded-lg border border-gray-300 dark:border-gray-700">
                        <button
                            type="button"
                            aria-label={`Quitar una unidad de ${item.producto}`}
                            onClick={() => onCantidad(item, item.cantidad - 1)}
                            disabled={ocupado || item.cantidad <= 1}
                            className="size-8 font-semibold text-gray-700 disabled:opacity-30 dark:text-gray-200"
                        >
                            −
                        </button>
                        <span className="w-7 text-center text-sm font-semibold text-gray-900 dark:text-white" aria-live="polite">{item.cantidad}</span>
                        <button
                            type="button"
                            aria-label={`Agregar una unidad de ${item.producto}`}
                            onClick={() => onCantidad(item, item.cantidad + 1)}
                            disabled={ocupado || item.cantidad >= 50 || !item.disponible}
                            className="size-8 font-semibold text-gray-700 disabled:opacity-30 dark:text-gray-200"
                        >
                            +
                        </button>
                    </div>
                    <span className="text-xs text-gray-500 dark:text-gray-400">{dinero(item.unitario)} c/u</span>
                    <button
                        type="button"
                        onClick={() => onQuitar(item)}
                        disabled={ocupado}
                        className="text-xs font-semibold text-red-600 hover:underline disabled:opacity-40 dark:text-red-400"
                    >
                        Quitar
                    </button>
                </div>
            </div>
        </li>
    );
}

export default function Carrito() {
    const [abierto, setAbierto] = useState(false);
    const [carrito, setCarrito] = useState(null);
    const [cargando, setCargando] = useState(false);
    const [ocupado, setOcupado] = useState(null);
    const [error, setError] = useState(null);
    const [confirmarVaciar, setConfirmarVaciar] = useState(false);
    const cerrarRef = useRef(null);

    const aplicar = useCallback((data) => {
        setCarrito(data.carrito);
        avisarCarrito(data.carrito?.cantidad ?? 0);
    }, []);

    const cargar = useCallback(() => {
        setCargando(true);
        setError(null);
        http.get('/carrito')
            .then((r) => aplicar(r.data))
            .catch((e) => setError(mensajeError(e, 'No pudimos cargar tu carrito.')))
            .finally(() => setCargando(false));
    }, [aplicar]);

    useEffect(() => {
        const abrir = () => {
            setAbierto(true);
            setConfirmarVaciar(false);
            cargar();
        };
        window.addEventListener('pideya-abrir-carrito', abrir);
        return () => window.removeEventListener('pideya-abrir-carrito', abrir);
    }, [cargar]);

    useEffect(() => {
        if (!abierto) return;
        const alTeclear = (e) => e.key === 'Escape' && setAbierto(false);
        document.addEventListener('keydown', alTeclear);
        const overflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        cerrarRef.current?.focus();
        return () => {
            document.removeEventListener('keydown', alTeclear);
            document.body.style.overflow = overflow;
        };
    }, [abierto]);

    const accion = async (id, peticion) => {
        setOcupado(id);
        setError(null);
        try {
            const { data } = await peticion();
            aplicar(data);
        } catch (e) {
            if (e.response?.status === 404) {
                cargar();
            }
            setError(mensajeError(e));
        } finally {
            setOcupado(null);
        }
    };

    const cambiarCantidad = (item, cantidad) => {
        if (cantidad < 1 || cantidad > 50) return;
        accion(item.id, () => http.patch(`/carrito/items/${item.id}`, { cantidad }));
    };

    const quitar = (item) => accion(item.id, () => http.delete(`/carrito/items/${item.id}`));

    const vaciar = () => {
        setConfirmarVaciar(false);
        accion('todo', () => http.delete('/carrito'));
    };

    if (!abierto) return null;

    const items = carrito?.items ?? [];
    const hayNoDisponibles = items.some((i) => !i.disponible);
    const vence = carrito?.expira_en
        ? new Date(carrito.expira_en).toLocaleTimeString('es-HN', { hour: 'numeric', minute: '2-digit' })
        : null;

    return (
        <div className="fixed inset-0 z-[100] flex justify-end" role="presentation">
            <div className="absolute inset-0 bg-black/50" onClick={() => setAbierto(false)} aria-hidden="true" />

            <aside
                role="dialog"
                aria-modal="true"
                aria-labelledby="carrito-titulo"
                className="relative flex h-full w-full max-w-md flex-col bg-white shadow-2xl dark:bg-gray-900"
            >
                <header className="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-4 dark:border-gray-800">
                    <div className="min-w-0">
                        <h2 id="carrito-titulo" className="text-lg font-bold text-gray-900 dark:text-white">Tu carrito</h2>
                        {carrito?.comercio && (
                            <a href={`/cliente/comercios/${carrito.comercio.id}`} className="text-sm font-medium text-[#459361] hover:underline">
                                {carrito.comercio.nombre}
                            </a>
                        )}
                    </div>
                    <button
                        ref={cerrarRef}
                        type="button"
                        onClick={() => setAbierto(false)}
                        aria-label="Cerrar carrito"
                        className="flex size-9 items-center justify-center rounded-full text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-800"
                    >
                        <svg className="size-5" fill="none" stroke="currentColor" strokeWidth="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path strokeLinecap="round" d="M6 6l12 12M18 6 6 18" />
                        </svg>
                    </button>
                </header>

                <div className="flex-1 overflow-y-auto px-5">
                    {cargando && !carrito && <p className="py-10 text-center text-sm text-gray-500">Cargando tu carrito...</p>}

                    {error && (
                        <p role="alert" className="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950 dark:text-red-300">
                            {error}
                        </p>
                    )}

                    {!cargando && !carrito && !error && (
                        <div className="py-16 text-center">
                            <p className="font-semibold text-gray-900 dark:text-white">Tu carrito está vacío</p>
                            <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">Agrega productos de un comercio para empezar tu pedido.</p>
                            <a href="/cliente" className="mt-5 inline-block rounded-xl bg-[#459361] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#3a7f53]">
                                Ver comercios
                            </a>
                        </div>
                    )}

                    {items.length > 0 && (
                        <ul className="divide-y divide-gray-100 dark:divide-gray-800">
                            {items.map((item) => (
                                <Linea
                                    key={item.id}
                                    item={item}
                                    ocupado={ocupado !== null}
                                    onCantidad={cambiarCantidad}
                                    onQuitar={quitar}
                                />
                            ))}
                        </ul>
                    )}
                </div>

                {items.length > 0 && (
                    <footer className="space-y-3 border-t border-gray-200 px-5 py-4 dark:border-gray-800">
                        <div className="flex items-center justify-between">
                            <span className="text-sm text-gray-600 dark:text-gray-300">
                                Subtotal ({carrito.cantidad} {carrito.cantidad === 1 ? 'producto' : 'productos'})
                            </span>
                            <span className="text-lg font-bold text-gray-900 dark:text-white">{dinero(carrito.subtotal)}</span>
                        </div>
                        <p className="text-xs text-gray-500 dark:text-gray-400">
                            El envío y el ISV se calculan al pagar.{vence && ` Tu carrito se guarda hasta las ${vence}`}
                        </p>

                        {hayNoDisponibles && (
                            <p className="text-xs font-semibold text-red-600 dark:text-red-400">Quita los productos que ya no están disponibles.</p>
                        )}

                        <button
                            type="button"
                            disabled
                            title="El pago estará disponible pronto"
                            className="flex h-12 w-full items-center justify-between rounded-xl bg-[#459361] px-5 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <span>Ir a pagar</span>
                            <span>{dinero(carrito.subtotal)}</span>
                        </button>
                        <p className="text-center text-xs text-gray-400">El pago estará disponible pronto.</p>

                        {confirmarVaciar ? (
                            <div className="flex items-center justify-center gap-3 text-sm">
                                <span className="text-gray-700 dark:text-gray-300">¿Vaciar el carrito?</span>
                                <button type="button" onClick={vaciar} className="font-semibold text-red-600 hover:underline dark:text-red-400">
                                    Sí, vaciar
                                </button>
                                <button type="button" onClick={() => setConfirmarVaciar(false)} className="font-semibold text-gray-600 hover:underline dark:text-gray-300">
                                    Cancelar
                                </button>
                            </div>
                        ) : (
                            <button
                                type="button"
                                onClick={() => setConfirmarVaciar(true)}
                                disabled={ocupado !== null}
                                className="w-full text-center text-sm font-semibold text-gray-500 hover:text-red-600 disabled:opacity-40 dark:text-gray-400"
                            >
                                Vaciar carrito
                            </button>
                        )}
                    </footer>
                )}
            </aside>
        </div>
    );
}
