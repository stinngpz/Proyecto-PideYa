
const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

export const dinero = (valor) =>
    'L ' + Number(valor || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

export async function peticion(url, metodo = 'GET', cuerpo = null, signal = undefined) {
    try {
        const respuesta = await fetch(url, {
            method: metodo,
            signal,
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrf(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: cuerpo ? JSON.stringify(cuerpo) : undefined,
        });
        const datos = await respuesta.json().catch(() => ({}));
        return { ok: respuesta.ok, estado: respuesta.status, datos };
    } catch (error) {
        if (error.name === 'AbortError') return { ok: false, abortado: true, estado: 0, datos: {} };
        return { ok: false, estado: 0, datos: { message: 'No pudimos conectar con el servidor. Revisa tu conexión.' } };
    }
}

export function mensajeError(r) {
    if (r.estado === 419) return 'Tu sesión venció. Recarga la página e intenta de nuevo.';
    if (r.estado === 401) return 'Inicia sesión para continuar.';
    if (r.datos?.errors) return Object.values(r.datos.errors).flat().join(' ');
    return r.datos?.message || 'Algo salió mal. Intenta de nuevo.';
}

export function avisarCarrito(cantidad) {
    window.dispatchEvent(new CustomEvent('carrito:actualizado', { detail: { cantidad } }));
}


export async function agregarItem(urlCarrito, { id_comercio_producto, cantidad = 1, notas = null, opciones = [], reemplazar = false }) {
    const r = await peticion(`${urlCarrito}/items`, 'POST', { id_comercio_producto, cantidad, notas, opciones, reemplazar });
    if (r.ok) avisarCarrito(r.datos.carrito?.cantidad ?? 0);
    return r;
}

const CLAVE_DIRECCION = 'pideya.direccion';

export function recordarDireccion(id) {
    try {
        sessionStorage.setItem(CLAVE_DIRECCION, String(id));
    } catch {
    }
}


export function direccionInicial(direcciones, enUrl = null) {
    if (!direcciones.length) return null;

    let recordada = null;
    try {
        recordada = Number(sessionStorage.getItem(CLAVE_DIRECCION));
    } catch {
        recordada = null;
    }

    const existe = (id) => direcciones.find((d) => d.id_direccion === Number(id));

    return (
        existe(enUrl)?.id_direccion ??
        existe(recordada)?.id_direccion ??
        direcciones.find((d) => d.es_predeterminada)?.id_direccion ??
        direcciones[0].id_direccion
    );
}
