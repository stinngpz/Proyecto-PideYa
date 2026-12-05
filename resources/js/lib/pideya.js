import { useEffect, useState } from 'react';
import axios from 'axios';

// Cliente HTTP para la API pública y el carrito (usa la cookie de sesión y el token XSRF)
export const http = axios.create({
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

export const dinero = (n) =>
    `L ${Number(n || 0).toLocaleString('es-HN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;

export const costoDelivery = (n) => (Number(n) === 0 ? 'Gratis' : dinero(n));

// Devuelve el valor solo después de que se deja de cambiar (para el buscador en vivo)
export function useDebounced(valor, ms = 300) {
    const [v, setV] = useState(valor);
    useEffect(() => {
        const t = setTimeout(() => setV(valor), ms);
        return () => clearTimeout(t);
    }, [valor, ms]);
    return v;
}

// Mensaje legible a partir de un error de axios (Laravel responde { message, errors })
export function mensajeError(e, porDefecto = 'Ocurrió un error. Intenta de nuevo.') {
    const d = e?.response?.data;
    return d?.errors ? Object.values(d.errors).flat()[0] : d?.message || porDefecto;
}

export const avisarCarrito = (cantidad) =>
    window.dispatchEvent(new CustomEvent('carrito:actualizado', { detail: { cantidad } }));
