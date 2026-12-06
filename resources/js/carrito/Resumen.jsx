import { dinero } from './api';

function Fila({ etiqueta, detalle, valor, tenue = false, sangria = false }) {
    return (
        <div className={`flex items-start justify-between gap-3 text-sm ${sangria ? 'pl-4' : ''}`}>
            <div>
                <p className={tenue ? 'text-gray-500 dark:text-gray-400' : 'text-gray-700 dark:text-gray-300'}>{etiqueta}</p>
                {detalle && <p className="text-xs text-gray-500 dark:text-gray-400">{detalle}</p>}
            </div>
            <p className={`shrink-0 tabular-nums ${tenue ? 'text-gray-500 dark:text-gray-400' : 'font-medium text-gray-800 dark:text-white'}`}>{valor}</p>
        </div>
    );
}

export default function Resumen({ subtotal, cotizacion, cargando, error, hayDireccion }) {
    const envio = cotizacion?.envio_detalle;
    const detalleEnvio = cotizacion
        ? `${cotizacion.distancia_km.toFixed(2)} km hasta ${cotizacion.sucursal.nombre}` +
          (envio
              ? ` · ${dinero(envio.tarifa_base)} base` +
                (envio.km_cobrados > 0 ? ` + ${envio.km_cobrados.toFixed(2)} km × ${dinero(envio.costo_por_km)}` : ` (hasta ${envio.km_incluidos} km incluidos)`)
              : '')
        : null;

    return (
        <div className={`space-y-3 transition-opacity ${cargando ? 'opacity-60' : ''}`} aria-live="polite">
            <Fila etiqueta="Subtotal" detalle="Precios con ISV incluido" valor={dinero(subtotal)} />

            {cotizacion?.oferta && cotizacion.descuento_oferta > 0 && (
                <div className="flex items-start justify-between gap-3 rounded-xl bg-[#76BB20]/10 px-3 py-2 text-sm">
                    <div>
                        <p className="font-semibold text-[#2f6b3f] dark:text-[#76BB20]">Oferta aplicada · {cotizacion.oferta.etiqueta}</p>
                        <p className="text-xs text-gray-600 dark:text-gray-400">{cotizacion.oferta.nombre}</p>
                    </div>
                    <p className="shrink-0 font-semibold text-[#2f6b3f] tabular-nums dark:text-[#76BB20]">- {dinero(cotizacion.descuento_oferta)}</p>
                </div>
            )}

            {cotizacion?.cupon?.monto > 0 && (
                <div className="flex items-start justify-between gap-3 rounded-xl bg-[#76BB20]/10 px-3 py-2 text-sm">
                    <div>
                        <p className="font-semibold text-[#2f6b3f] dark:text-[#76BB20]">Cupón {cotizacion.cupon.codigo}</p>
                        {cotizacion.cupon.nombre && <p className="text-xs text-gray-600 dark:text-gray-400">{cotizacion.cupon.nombre}</p>}
                    </div>
                    <p className="shrink-0 font-semibold text-[#2f6b3f] tabular-nums dark:text-[#76BB20]">- {dinero(cotizacion.cupon.monto)}</p>
                </div>
            )}

            {cotizacion?.descuento_tercera_edad > 0 && (
                <Fila etiqueta={`Descuento tercera edad (${cotizacion.porcentaje_tercera_edad} %)`} detalle="Ley del Adulto Mayor" valor={`- ${dinero(cotizacion.descuento_tercera_edad)}`} />
            )}

            {cotizacion && (
                <>
                    <Fila sangria tenue etiqueta="Base gravada" valor={dinero(cotizacion.base_gravada)} />
                    <Fila sangria tenue etiqueta="ISV 15 %" valor={dinero(cotizacion.isv)} />
                </>
            )}

            {cotizacion ? (
                <Fila etiqueta="Envío" detalle={detalleEnvio} valor={dinero(cotizacion.tarifa_envio)} />
            ) : (
                <Fila
                    etiqueta="Envío"
                    detalle={hayDireccion ? (error ? null : 'Calculando según la distancia...') : 'Elige una dirección para calcularlo'}
                    valor="—"
                />
            )}

            {cotizacion && cotizacion.propina > 0 && <Fila etiqueta="Propina" valor={dinero(cotizacion.propina)} />}

            <div className="flex items-center justify-between border-t border-gray-200 pt-3 dark:border-gray-700">
                <p className="font-semibold text-gray-800 dark:text-white">Total</p>
                <p className="text-xl font-bold tabular-nums text-gray-900 dark:text-white">
                    {cotizacion ? dinero(cotizacion.total) : '—'}
                </p>
            </div>

            {error && (
                <p role="alert" className="rounded-lg bg-red-50 p-3 text-sm text-red-700 dark:bg-red-500/10 dark:text-red-300">
                    {error}
                </p>
            )}

            {cotizacion && !cotizacion.sucursal.abierta && (
                <p className="rounded-lg bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-500/10 dark:text-amber-300">
                    La sucursal más cercana está cerrada ahora. El comercio verá tu pedido cuando abra.
                </p>
            )}
        </div>
    );
}
