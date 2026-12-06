import { useEffect, useState } from 'react';
import { peticion, mensajeError, dinero, avisarCarrito, direccionInicial, recordarDireccion } from '../carrito/api';
import useCotizacion from '../carrito/useCotizacion';
import Resumen from '../carrito/Resumen';
import { Mas, Menos, Papelera } from '../carrito/Iconos';

const botonCantidad =
    'flex size-8 items-center justify-center rounded-full border border-gray-300 text-gray-700 transition hover:bg-gray-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#459361] disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700';

function Foto({ item }) {
    if (item.foto) {
        return <img src={item.foto} alt="" className="size-20 shrink-0 rounded-xl object-cover" />;
    }
    return (
        <div className="flex size-20 shrink-0 items-center justify-center rounded-xl bg-[#F0E7E2] text-2xl font-bold text-[#459361] dark:bg-gray-700">
            {item.producto?.[0] ?? '?'}
        </div>
    );
}

function Linea({ item, ocupado, onCantidad, onQuitar }) {
    return (
        <li className={`flex gap-4 py-4 ${item.disponible ? '' : 'opacity-70'}`}>
            <Foto item={item} />

            <div className="min-w-0 flex-1">
                <div className="flex items-start justify-between gap-3">
                    <div className="min-w-0">
                        <p className="font-semibold text-gray-800 dark:text-white">{item.producto}</p>
                        {item.opciones.length > 0 && (
                            <p className="text-sm text-gray-500 dark:text-gray-400">
                                {item.opciones.map((o) => o.nombre + (o.precio > 0 ? ` (+${dinero(o.precio)})` : '')).join(', ')}
                            </p>
                        )}
                        {item.notas && <p className="text-sm italic text-gray-500 dark:text-gray-400">“{item.notas}”</p>}
                        {!item.disponible && (
                            <p className="mt-1 inline-block rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-700 dark:bg-red-500/20 dark:text-red-300">
                                No disponible
                            </p>
                        )}
                    </div>
                    <p className="shrink-0 font-semibold tabular-nums text-gray-800 dark:text-white">{dinero(item.subtotal)}</p>
                </div>

                <div className="mt-3 flex items-center justify-between">
                    <div className="flex items-center gap-3">
                        <button
                            type="button"
                            className={botonCantidad}
                            aria-label={`Quitar una unidad de ${item.producto}`}
                            disabled={ocupado || item.cantidad <= 1}
                            onClick={() => onCantidad(item, item.cantidad - 1)}
                        >
                            <Menos />
                        </button>
                        <span className="w-6 text-center font-medium tabular-nums dark:text-white" aria-live="polite">{item.cantidad}</span>
                        <button
                            type="button"
                            className={botonCantidad}
                            aria-label={`Agregar una unidad de ${item.producto}`}
                            disabled={ocupado || item.cantidad >= 50}
                            onClick={() => onCantidad(item, item.cantidad + 1)}
                        >
                            <Mas />
                        </button>
                        <span className="text-sm text-gray-500 dark:text-gray-400">{dinero(item.unitario)} c/u</span>
                    </div>

                    <button
                        type="button"
                        className="rounded-lg p-2 text-gray-500 transition hover:bg-red-50 hover:text-red-600 focus-visible:outline-2 focus-visible:outline-red-500 disabled:opacity-40 dark:hover:bg-red-500/10"
                        aria-label={`Quitar ${item.producto} del carrito`}
                        disabled={ocupado}
                        onClick={() => onQuitar(item)}
                    >
                        <Papelera />
                    </button>
                </div>
            </div>
        </li>
    );
}

export default function Carrito({ urls, invitado = false }) {
    const [carrito, setCarrito] = useState(null);
    const [direcciones, setDirecciones] = useState([]);
    const [idDireccion, setIdDireccion] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [errorCarga, setErrorCarga] = useState(null);
    const [aviso, setAviso] = useState(null);
    const [ocupado, setOcupado] = useState(false);
    const [confirmarVaciar, setConfirmarVaciar] = useState(false);

    useEffect(() => {
        let activo = true;

        Promise.all([peticion(urls.carrito), invitado ? Promise.resolve({ ok: false }) : peticion(urls.direcciones)]).then(([rCarrito, rDirecciones]) => {
            if (!activo) return;

            if (!rCarrito.ok) {
                setErrorCarga(mensajeError(rCarrito));
            } else {
                setCarrito(rCarrito.datos.carrito);
                avisarCarrito(rCarrito.datos.carrito?.cantidad ?? 0);
            }

            if (rDirecciones.ok) {
                setDirecciones(rDirecciones.datos);
                setIdDireccion(direccionInicial(rDirecciones.datos));
            }
            setCargando(false);
        });

        return () => {
            activo = false;
        };
    }, [urls]);

    const { cotizacion, error: errorCotizacion, cargando: calculando } = useCotizacion({
        url: urls.cotizar,
        idDireccion,
        propina: 0,
        clave: carrito ? `${carrito.subtotal}|${carrito.cantidad}` : null,
        activo: Boolean(carrito) && !invitado,
    });

    function aplicar(r) {
        if (r.ok) {
            setCarrito(r.datos.carrito);
            avisarCarrito(r.datos.carrito?.cantidad ?? 0);
            setAviso(null);
        } else {
            setAviso(mensajeError(r));
        }
    }

    async function cambiarCantidad(item, cantidad) {
        setOcupado(true);
        aplicar(await peticion(`${urls.carrito}/items/${item.id}`, 'PATCH', { cantidad }));
        setOcupado(false);
    }

    async function quitar(item) {
        setOcupado(true);
        aplicar(await peticion(`${urls.carrito}/items/${item.id}`, 'DELETE'));
        setOcupado(false);
    }

    async function vaciar() {
        setOcupado(true);
        aplicar(await peticion(urls.carrito, 'DELETE'));
        setConfirmarVaciar(false);
        setOcupado(false);
    }

    function elegirDireccion(id) {
        setIdDireccion(id);
        recordarDireccion(id);
    }

    if (cargando) {
        return <p className="p-6 text-sm text-gray-500 dark:text-gray-400">Cargando tu carrito...</p>;
    }

    if (errorCarga) {
        return (
            <div role="alert" className="mx-auto max-w-xl rounded-2xl bg-red-50 p-6 text-red-700 dark:bg-red-500/10 dark:text-red-300">
                {errorCarga}
            </div>
        );
    }

    if (!carrito) {
        return (
            <div className="mx-auto max-w-xl rounded-2xl bg-white p-10 text-center shadow dark:bg-gray-800">
                <h1 className="text-xl font-semibold text-gray-800 dark:text-white">Tu carrito está vacío</h1>
                <p className="mt-2 text-gray-500 dark:text-gray-400">Elige un comercio y agrega lo que se te antoje.</p>
                {aviso && <p role="alert" className="mt-3 text-sm text-red-600">{aviso}</p>}
                <a href={urls.inicio} className="mt-6 inline-block rounded-lg bg-[#459361] px-5 py-2 font-semibold text-white hover:bg-[#3b7d54]">
                    Ver comercios
                </a>
            </div>
        );
    }

    const hayNoDisponibles = carrito.items.some((i) => !i.disponible);
    const motivoBloqueo = !direcciones.length
        ? 'Agrega una dirección para calcular el envío.'
        : hayNoDisponibles
          ? 'Quita los productos no disponibles para continuar.'
          : errorCotizacion
            ? 'Elige otra dirección para continuar.'
            : null;
    const puedeContinuar = !motivoBloqueo && Boolean(cotizacion) && !calculando && !ocupado;
    const vence = new Date(carrito.expira_en).toLocaleTimeString('es-HN', { hour: '2-digit', minute: '2-digit' });

    return (
        <div className="mx-auto grid max-w-5xl gap-6 lg:grid-cols-[1fr_380px]">
            <section className="h-fit rounded-2xl bg-white p-6 shadow dark:bg-gray-800">
                <a href={`/cliente/comercios/${carrito.comercio.id}`} className="mb-3 inline-flex items-center gap-1 text-sm font-semibold text-[#459361] hover:underline">
                    ← Seguir comprando en {carrito.comercio.nombre}
                </a>
                <h1 className="text-xl font-semibold text-gray-800 dark:text-white">Tu pedido en {carrito.comercio.nombre}</h1>
                <p className="mt-1 text-sm text-gray-500 dark:text-gray-400">
                    Cada pedido es de un solo comercio. Si agregas algo de otro, te preguntaremos si quieres vaciar este carrito.
                </p>

                {aviso && (
                    <p role="alert" className="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                        {aviso}
                    </p>
                )}

                <ul className="mt-2 divide-y divide-gray-200 dark:divide-gray-700">
                    {carrito.items.map((item) => (
                        <Linea key={item.id} item={item} ocupado={ocupado} onCantidad={cambiarCantidad} onQuitar={quitar} />
                    ))}
                </ul>

                <div className="mt-2 flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 pt-4 dark:border-gray-700">
                    <p className="text-xs text-gray-500 dark:text-gray-400">Guardamos tu carrito hasta las {vence}.</p>

                    {confirmarVaciar ? (
                        <div className="flex items-center gap-3 text-sm">
                            <span className="text-gray-600 dark:text-gray-300">¿Vaciar todo el carrito?</span>
                            <button type="button" onClick={vaciar} disabled={ocupado} className="font-semibold text-red-600 hover:underline disabled:opacity-40">
                                Sí, vaciar
                            </button>
                            <button type="button" onClick={() => setConfirmarVaciar(false)} className="font-semibold text-gray-600 hover:underline dark:text-gray-300">
                                Cancelar
                            </button>
                        </div>
                    ) : (
                        <button type="button" onClick={() => setConfirmarVaciar(true)} className="text-sm font-semibold text-gray-600 hover:text-red-600 dark:text-gray-300">
                            Vaciar carrito
                        </button>
                    )}
                </div>
            </section>

            <aside className="h-fit space-y-5 rounded-2xl bg-white p-6 shadow lg:sticky lg:top-24 dark:bg-gray-800">
                <h2 className="text-lg font-semibold text-gray-800 dark:text-white">Resumen</h2>

                {invitado ? (
                    <>
                        <div className="flex justify-between text-sm">
                            <span className="text-gray-500 dark:text-gray-400">Subtotal</span>
                            <span className="font-semibold text-gray-800 dark:text-white">{dinero(carrito.subtotal)}</span>
                        </div>
                        <p className="rounded-lg bg-[#F0E7E2] p-3 text-sm text-[#022c22]">
                            Para pagar, inicia sesión o crea tu cuenta. Tu carrito se guarda y el envío se calcula con tu dirección.
                        </p>
                        <a
                            href={urls.checkout}
                            className="block w-full rounded-lg bg-[#459361] py-3 text-center font-semibold text-white transition hover:bg-[#3b7d54]"
                        >
                            Continuar al pago
                        </a>
                    </>
                ) : (
                    <>

                <div>
                    <label htmlFor="direccion" className="mb-1 block text-sm font-medium text-gray-700 dark:text-gray-300">Entregar en</label>
                    {direcciones.length > 0 ? (
                        <select
                            id="direccion"
                            value={idDireccion ?? ''}
                            onChange={(e) => elegirDireccion(Number(e.target.value))}
                            className="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                        >
                            {direcciones.map((d) => (
                                <option key={d.id_direccion} value={d.id_direccion}>
                                    {d.nombre} · {d.detalle_calle}
                                </option>
                            ))}
                        </select>
                    ) : (
                        <p className="text-sm text-gray-500 dark:text-gray-400">
                            Aún no tienes direcciones.{' '}
                            <a href={urls.nuevaDireccion} className="font-semibold text-[#459361] hover:underline">Agrega una</a> para calcular el envío.
                        </p>
                    )}
                </div>

                <Resumen subtotal={carrito.subtotal} cotizacion={cotizacion} cargando={calculando} error={errorCotizacion} hayDireccion={Boolean(idDireccion)} />

                {puedeContinuar ? (
                    <a
                        href={`${urls.checkout}?direccion=${idDireccion}`}
                        className="block w-full rounded-lg bg-[#459361] py-3 text-center font-semibold text-white transition hover:bg-[#3b7d54] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#459361]"
                    >
                        Continuar al checkout
                    </a>
                ) : (
                    <>
                        <button type="button" disabled className="w-full cursor-not-allowed rounded-lg bg-gray-300 py-3 font-semibold text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                            Continuar al checkout
                        </button>
                        {motivoBloqueo && <p className="text-center text-sm text-gray-500 dark:text-gray-400">{motivoBloqueo}</p>}
                    </>
                )}
                    </>
                )}
            </aside>
        </div>
    );
}
