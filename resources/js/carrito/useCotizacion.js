import { useEffect, useState } from 'react';
import { peticion, mensajeError } from './api';


export default function useCotizacion({ url, idDireccion, propina = 0, cupon = '', clave, activo }) {
    const [cotizacion, setCotizacion] = useState(null);
    const [error, setError] = useState(null);
    const [cargando, setCargando] = useState(false);

    useEffect(() => {
        if (!activo || !idDireccion) {
            setCotizacion(null);
            setError(null);
            setCargando(false);
            return undefined;
        }

        const control = new AbortController();
        setCargando(true);

        const espera = setTimeout(async () => {
            const r = await peticion(url, 'POST', { id_direccion: idDireccion, propina, cupon: cupon || null }, control.signal);
            if (r.abortado) return;

            if (r.ok) {
                setCotizacion(r.datos);
                setError(null);
            } else {
                setCotizacion(null);
                setError(mensajeError(r));
            }
            setCargando(false);
        }, 250);

        return () => {
            clearTimeout(espera);
            control.abort();
        };
    }, [url, idDireccion, propina, cupon, clave, activo]);

    return { cotizacion, error, cargando };
}
