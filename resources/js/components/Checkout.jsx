import { useEffect, useState } from 'react';
import { peticion, mensajeError, dinero, avisarCarrito, direccionInicial, recordarDireccion } from '../carrito/api';
import useCotizacion from '../carrito/useCotizacion';
import Resumen from '../carrito/Resumen';
import MapaEntrega from '../carrito/MapaEntrega';
import { Check, Candado } from '../carrito/Iconos';

const INSTRUCCIONES_RAPIDAS = ['Dejar en recepción', 'Llamar al llegar', 'Dejar en la puerta', 'No tocar el timbre'];
const PROPINAS = [0, 10, 20, 30];
const PROPINA_MAXIMA = 500;
const LIMITE_INSTRUCCIONES = 255;

const tarjeta = 'rounded-2xl bg-white p-6 shadow dark:bg-gray-800';
const titulo = 'text-lg font-semibold text-gray-800 dark:text-white';
const chip = (activo) =>
    `rounded-full border px-4 py-1.5 text-sm font-medium transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#459361] ${
        activo
            ? 'border-[#459361] bg-[#459361] text-white'
            : 'border-gray-300 text-gray-700 hover:bg-gray-100 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700'
    }`;

function Confirmacion({ pedido, urls }) {
    return (
        <div className="mx-auto max-w-xl space-y-6 rounded-2xl bg-white p-8 text-center shadow dark:bg-gray-800" role="status">
            <div className="mx-auto flex size-16 items-center justify-center rounded-full bg-[#76BB20] text-white">
                <Check />
            </div>

            <div>
                <h1 className="text-2xl font-bold text-gray-800 dark:text-white">¡Pedido confirmado!</h1>
                <p className="mt-1 text-gray-500 dark:text-gray-400">
                    Pedido #{pedido.id} en {pedido.comercio}. Llega en unos {pedido.eta_minutos} minutos.
                </p>
            </div>

            <dl className="space-y-3 rounded-xl bg-[#F0E7E2]/60 p-5 text-left text-sm dark:bg-gray-900">
                <div className="flex justify-between gap-4">
                    <dt className="text-gray-500 dark:text-gray-400">Entrega en</dt>
                    <dd className="text-right font-medium text-gray-800 dark:text-white">{pedido.direccion}</dd>
                </div>
                {pedido.instrucciones && (
                    <div className="flex justify-between gap-4">
                        <dt className="text-gray-500 dark:text-gray-400">Instrucciones</dt>
                        <dd className="text-right font-medium text-gray-800 dark:text-white">{pedido.instrucciones}</dd>
                    </div>
                )}
                <div className="flex justify-between gap-4">
                    <dt className="text-gray-500 dark:text-gray-400">Pago simulado</dt>
                    <dd className="font-medium text-gray-800 dark:text-white">Aprobado · {pedido.transaccion}</dd>
                </div>
                <div className="flex justify-between gap-4">
                    <dt className="text-gray-500 dark:text-gray-400">Estado</dt>
                    <dd className="font-medium text-gray-800 dark:text-white">{pedido.estado}, esperando al comercio</dd>
                </div>
                <div className="flex justify-between gap-4 border-t border-gray-300 pt-3 dark:border-gray-700">
                    <dt className="font-semibold text-gray-800 dark:text-white">Total</dt>
                    <dd className="text-lg font-bold tabular-nums text-gray-900 dark:text-white">{dinero(pedido.total)}</dd>
                </div>
            </dl>

            <div className="flex flex-wrap justify-center gap-3">
                <a href={`${urls.misPedidos}/${pedido.id}`} className="inline-block rounded-lg bg-[#459361] px-6 py-2.5 font-semibold text-white hover:bg-[#3b7d54]">
                    Seguir mi pedido
                </a>
                <a href={urls.inicio} className="inline-block rounded-lg border border-[#459361] px-6 py-2.5 font-semibold text-[#459361]">
                    Volver al inicio
                </a>
            </div>
        </div>
    );
}

export default function Checkout({ urls }) {
    const [carrito, setCarrito] = useState(null);
    const [direcciones, setDirecciones] = useState([]);
    const [idDireccion, setIdDireccion] = useState(null);
    const [cargando, setCargando] = useState(true);
    const [errorCarga, setErrorCarga] = useState(null);

    const [rapidas, setRapidas] = useState([]);
    const [notas, setNotas] = useState('');
    const [propinaPreset, setPropinaPreset] = useState(0);
    const [otraPropina, setOtraPropina] = useState(false);
    const [propinaTexto, setPropinaTexto] = useState('');
    const [cuponTexto, setCuponTexto] = useState('');
    const [cupon, setCupon] = useState('');

    const [enviando, setEnviando] = useState(false);
    const [errorPedido, setErrorPedido] = useState(null);
    const [pedido, setPedido] = useState(null);

    useEffect(() => {
        let activo = true;
        const enUrl = new URLSearchParams(window.location.search).get('direccion');

        Promise.all([peticion(urls.carrito), peticion(urls.direcciones)]).then(([rCarrito, rDirecciones]) => {
            if (!activo) return;

            if (!rCarrito.ok) setErrorCarga(mensajeError(rCarrito));
            else setCarrito(rCarrito.datos.carrito);

            if (rDirecciones.ok) {
                setDirecciones(rDirecciones.datos);
                setIdDireccion(direccionInicial(rDirecciones.datos, enUrl));
            }
            setCargando(false);
        });

        return () => {
            activo = false;
        };
    }, [urls]);

    const propina = otraPropina
        ? Math.min(PROPINA_MAXIMA, Math.max(0, Math.round((parseFloat(propinaTexto) || 0) * 100) / 100))
        : propinaPreset;

    const { cotizacion, error: errorCotizacion, cargando: calculando } = useCotizacion({
        url: urls.cotizar,
        idDireccion,
        propina,
        cupon,
        clave: carrito ? `${carrito.subtotal}|${carrito.cantidad}` : null,
        activo: Boolean(carrito) && !pedido,
    });

    const instrucciones = [...rapidas, notas.trim()].filter(Boolean).join('. ');
    const instruccionesLargas = instrucciones.length > LIMITE_INSTRUCCIONES;

    function elegirDireccion(id) {
        setIdDireccion(id);
        recordarDireccion(id);
        setErrorPedido(null);
    }

    function alternarRapida(frase) {
        setRapidas((actuales) => (actuales.includes(frase) ? actuales.filter((f) => f !== frase) : [...actuales, frase]));
    }

    async function confirmar() {
        setEnviando(true);
        setErrorPedido(null);

        const r = await peticion(urls.confirmar, 'POST', {
            id_direccion: idDireccion,
            instrucciones: instrucciones || null,
            metodo_pago: 'simulado',
            propina,
            cupon: cupon || null,
        });

        if (r.ok) {
            setPedido(r.datos.pedido);
            avisarCarrito(0);
            window.scrollTo({ top: 0, behavior: 'smooth' });
        } else {
            setErrorPedido(mensajeError(r));
        }
        setEnviando(false);
    }

    if (cargando) return <p className="p-6 text-sm text-gray-500 dark:text-gray-400">Cargando checkout...</p>;

    if (pedido) return <Confirmacion pedido={pedido} urls={urls} />;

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
                <h1 className="text-xl font-semibold text-gray-800 dark:text-white">No tienes productos para pedir</h1>
                <p className="mt-2 text-gray-500 dark:text-gray-400">Tu carrito está vacío o venció.</p>
                <a href={urls.inicio} className="mt-6 inline-block rounded-lg bg-[#459361] px-5 py-2 font-semibold text-white hover:bg-[#3b7d54]">
                    Ver comercios
                </a>
            </div>
        );
    }

    const hayNoDisponibles = carrito.items.some((i) => !i.disponible);
    const puedeConfirmar = Boolean(cotizacion) && !cotizacion?.cupon?.error && !calculando && !enviando && !errorCotizacion && !hayNoDisponibles && !instruccionesLargas && Boolean(idDireccion);

    return (
        <div className="mx-auto grid max-w-6xl gap-6 lg:grid-cols-[1fr_380px]">
            <div className="space-y-6">
                <section className={tarjeta}>
                    <h1 className={titulo}>Dirección de entrega</h1>

                    {direcciones.length === 0 ? (
                        <p className="mt-3 text-sm text-gray-500 dark:text-gray-400">
                            Para pedir necesitas una dirección guardada.{' '}
                            <a href={urls.nuevaDireccion} className="font-semibold text-[#459361] hover:underline">Agregar dirección</a>
                        </p>
                    ) : (
                        <div className="mt-4 space-y-4">
                            <MapaEntrega direcciones={direcciones} idDireccion={idDireccion} onElegir={elegirDireccion} sucursal={cotizacion?.sucursal} sucursales={cotizacion?.sucursales} />
                            <p className="text-xs text-gray-500 dark:text-gray-400">
                                Toca un punto del mapa para elegir la dirección. Los pines son las sucursales; la verde prepara tu pedido.
                            </p>

                            <fieldset className="space-y-2">
                                <legend className="sr-only">Direcciones guardadas</legend>
                                {direcciones.map((d) => {
                                    const activa = d.id_direccion === idDireccion;
                                    return (
                                        <label
                                            key={d.id_direccion}
                                            className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition ${
                                                activa ? 'border-[#459361] bg-[#459361]/5' : 'border-gray-200 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/40'
                                            }`}
                                        >
                                            <input
                                                type="radio"
                                                name="direccion"
                                                className="mt-1 accent-[#459361]"
                                                checked={activa}
                                                onChange={() => elegirDireccion(d.id_direccion)}
                                            />
                                            <span className="text-sm">
                                                <span className="font-semibold text-gray-800 dark:text-white">{d.nombre}</span>
                                                {d.es_predeterminada && (
                                                    <span className="ml-2 rounded-full bg-[#76BB20] px-2 py-0.5 text-xs font-bold text-white">Predeterminada</span>
                                                )}
                                                <span className="block text-gray-600 dark:text-gray-300">{d.detalle_calle}</span>
                                                <span className="block text-gray-500 dark:text-gray-400">
                                                    {d.zona ? `${d.zona.nombre}, ${d.zona.ciudad.nombre} · ` : ''}Ref: {d.referencia}
                                                </span>
                                            </span>
                                        </label>
                                    );
                                })}
                            </fieldset>

                            <a href={urls.nuevaDireccion} className="inline-block text-sm font-semibold text-[#459361] hover:underline">
                                Guardar otra dirección
                            </a>
                        </div>
                    )}
                </section>

                <section className={tarjeta}>
                    <h2 className={titulo}>Instrucciones de entrega</h2>
                    <div className="mt-3 flex flex-wrap gap-2">
                        {INSTRUCCIONES_RAPIDAS.map((frase) => (
                            <button key={frase} type="button" aria-pressed={rapidas.includes(frase)} className={chip(rapidas.includes(frase))} onClick={() => alternarRapida(frase)}>
                                {frase}
                            </button>
                        ))}
                    </div>

                    <label htmlFor="notas" className="mt-4 block text-sm font-medium text-gray-700 dark:text-gray-300">Algo más para el repartidor</label>
                    <textarea
                        id="notas"
                        rows={2}
                        value={notas}
                        onChange={(e) => setNotas(e.target.value)}
                        placeholder="Apartamento 3B, el timbre no funciona..."
                        className="mt-1 w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                    />
                    <p className={`mt-1 text-xs ${instruccionesLargas ? 'text-red-600' : 'text-gray-500 dark:text-gray-400'}`}>
                        {instrucciones.length}/{LIMITE_INSTRUCCIONES} caracteres
                    </p>
                </section>

                <section className={tarjeta}>
                    <h2 className={titulo}>Método de pago</h2>
                    <div className="mt-3 flex items-start gap-3 rounded-xl border border-[#459361] bg-[#459361]/5 p-4">
                        <input type="radio" checked readOnly aria-label="Pago simulado" className="mt-1 accent-[#459361]" />
                        <div className="text-sm">
                            <p className="font-semibold text-gray-800 dark:text-white">Pago simulado</p>
                            <p className="text-gray-600 dark:text-gray-300">Se aprueba al confirmar. No se hace ningún cobro real.</p>
                        </div>
                    </div>
                </section>

                <section className={tarjeta}>
                    <h2 className={titulo}>Propina para el repartidor</h2>
                    <div className="mt-3 flex flex-wrap items-center gap-2">
                        {PROPINAS.map((monto) => {
                            const activo = !otraPropina && propinaPreset === monto;
                            return (
                                <button
                                    key={monto}
                                    type="button"
                                    aria-pressed={activo}
                                    className={chip(activo)}
                                    onClick={() => {
                                        setOtraPropina(false);
                                        setPropinaPreset(monto);
                                    }}
                                >
                                    {monto === 0 ? 'Sin propina' : dinero(monto)}
                                </button>
                            );
                        })}
                        <button type="button" aria-pressed={otraPropina} className={chip(otraPropina)} onClick={() => setOtraPropina(true)}>
                            Otra
                        </button>
                        {otraPropina && (
                            <label className="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                L
                                <input
                                    type="number"
                                    inputMode="decimal"
                                    min="0"
                                    max={PROPINA_MAXIMA}
                                    step="1"
                                    value={propinaTexto}
                                    onChange={(e) => setPropinaTexto(e.target.value)}
                                    aria-label="Monto de la propina en lempiras"
                                    className="w-24 rounded-lg border border-gray-300 bg-white px-3 py-1.5 dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                                />
                            </label>
                        )}
                    </div>
                    {otraPropina && parseFloat(propinaTexto) > PROPINA_MAXIMA && (
                        <p className="mt-2 text-xs text-gray-500 dark:text-gray-400">La propina máxima es {dinero(PROPINA_MAXIMA)}.</p>
                    )}
                </section>

                <section className={tarjeta}>
                    <h2 className={titulo}>¿Tienes un cupón?</h2>
                    {cupon ? (
                        <div className={`mt-3 flex items-center justify-between gap-3 rounded-xl border-2 border-dashed px-4 py-3 ${cotizacion?.cupon?.error ? 'border-red-300 bg-red-50 dark:bg-red-500/10' : 'border-[#76BB20] bg-[#76BB20]/10'}`}>
                            <div className="min-w-0 text-sm">
                                <p className="font-bold tracking-wider text-gray-900 dark:text-white">{cupon}</p>
                                <p className={cotizacion?.cupon?.error ? 'text-red-700 dark:text-red-300' : 'text-gray-600 dark:text-gray-300'}>
                                    {calculando ? 'Revisando...' : cotizacion?.cupon?.error || cotizacion?.cupon?.nombre || 'Código aplicado'}
                                </p>
                            </div>
                            <button
                                type="button"
                                onClick={() => {
                                    setCupon('');
                                    setCuponTexto('');
                                }}
                                className="shrink-0 text-sm font-semibold text-red-600 hover:underline"
                            >
                                Quitar
                            </button>
                        </div>
                    ) : (
                        <form
                            className="mt-3 flex gap-2"
                            onSubmit={(e) => {
                                e.preventDefault();
                                setCupon(cuponTexto.trim().toUpperCase());
                            }}
                        >
                            <input
                                type="text"
                                value={cuponTexto}
                                onChange={(e) => setCuponTexto(e.target.value)}
                                maxLength={50}
                                placeholder="Escribe tu código"
                                aria-label="Código de cupón"
                                className="min-w-0 flex-1 rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-sm uppercase placeholder:normal-case dark:border-gray-600 dark:bg-gray-900 dark:text-white"
                            />
                            <button type="submit" disabled={!cuponTexto.trim()} className="rounded-xl bg-[#022c22] px-5 py-2.5 text-sm font-semibold text-white disabled:opacity-40">
                                Aplicar
                            </button>
                        </form>
                    )}
                </section>
            </div>

            <aside className={`${tarjeta} h-fit space-y-5 lg:sticky lg:top-24`}>
                <div>
                    <h2 className={titulo}>Tu pedido en {carrito.comercio.nombre}</h2>
                    <ul className="mt-3 space-y-1 text-sm text-gray-600 dark:text-gray-300">
                        {carrito.items.map((item) => (
                            <li key={item.id} className="flex justify-between gap-3">
                                <span>
                                    {item.cantidad} × {item.producto}
                                </span>
                                <span className="tabular-nums">{dinero(item.subtotal)}</span>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm font-semibold text-[#459361]">
                        <a href={urls.carritoPagina} className="hover:underline">Editar carrito</a>
                        <a href={`/cliente/comercios/${carrito.comercio.id}`} className="hover:underline">← Seguir comprando</a>
                    </div>
                </div>

                <Resumen subtotal={carrito.subtotal} cotizacion={cotizacion} cargando={calculando} error={errorCotizacion} hayDireccion={Boolean(idDireccion)} />

                {hayNoDisponibles && (
                    <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                        Hay productos no disponibles. Quítalos desde el carrito para continuar.
                    </p>
                )}
                {errorPedido && (
                    <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                        {errorPedido}
                    </p>
                )}

                <button
                    type="button"
                    onClick={confirmar}
                    disabled={!puedeConfirmar}
                    className="flex w-full items-center justify-center gap-2 rounded-lg bg-[#459361] py-3 font-semibold text-white transition hover:bg-[#3b7d54] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#459361] disabled:cursor-not-allowed disabled:bg-gray-300 disabled:text-gray-600 dark:disabled:bg-gray-700 dark:disabled:text-gray-400"
                >
                    <Candado className="size-4" />
                    {enviando ? 'Confirmando...' : cotizacion ? `Confirmar pedido · ${dinero(cotizacion.total)}` : 'Confirmar pedido'}
                </button>
            </aside>
        </div>
    );
}
