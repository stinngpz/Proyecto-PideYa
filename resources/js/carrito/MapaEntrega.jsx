import { useEffect, useRef, useState } from 'react';

const CENTRO_HN = [14.0723, -87.1921];
export default function MapaEntrega({ direcciones, idDireccion, onElegir, sucursal }) {
    const contenedor = useRef(null);
    const mapa = useRef(null);
    const capa = useRef(null);
    const elegir = useRef(onElegir);
    const [disponible, setDisponible] = useState(true);

    elegir.current = onElegir;

    useEffect(() => {
        const L = window.L;
        if (!L) {
            setDisponible(false);
            return undefined;
        }

        mapa.current = L.map(contenedor.current).setView(CENTRO_HN, 12);
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; OpenStreetMap',
        }).addTo(mapa.current);
        capa.current = L.layerGroup().addTo(mapa.current);
        setTimeout(() => mapa.current?.invalidateSize(), 0);

        return () => {
            mapa.current?.remove();
            mapa.current = null;
        };
    }, []);

    useEffect(() => {
        const L = window.L;
        if (!L || !mapa.current) return;

        capa.current.clearLayers();
        const puntos = [];
        let elegida = null;

        direcciones.forEach((d) => {
            const activa = d.id_direccion === idDireccion;
            const posicion = [d.latitud_envio, d.longitud_envio];
            const marcador = L.circleMarker(posicion, {
                radius: activa ? 11 : 7,
                color: '#ffffff',
                weight: 2,
                fillColor: activa ? '#459361' : '#9ca3af',
                fillOpacity: 1,
            }).addTo(capa.current);

            marcador.bindTooltip(d.nombre, { permanent: activa, direction: 'top' });
            marcador.on('click', () => elegir.current(d.id_direccion));

            if (activa) {
                elegida = posicion;
                puntos.push(posicion);
            }
        });

        if (sucursal) {
            const posicion = [sucursal.latitud, sucursal.longitud];
            L.circleMarker(posicion, { radius: 9, color: '#ffffff', weight: 2, fillColor: '#f59e0b', fillOpacity: 1 })
                .bindTooltip(`Sucursal: ${sucursal.nombre}`, { direction: 'top' })
                .addTo(capa.current);
            puntos.push(posicion);

            if (elegida) {
                L.polyline([posicion, elegida], { color: '#459361', weight: 3, dashArray: '6 8' }).addTo(capa.current);
            }
        }

        if (puntos.length > 1) {
            mapa.current.fitBounds(puntos, { padding: [40, 40], maxZoom: 16 });
        } else if (puntos.length === 1) {
            mapa.current.setView(puntos[0], 15);
        } else if (direcciones.length > 0) {
            mapa.current.fitBounds(direcciones.map((d) => [d.latitud_envio, d.longitud_envio]), { padding: [40, 40], maxZoom: 15 });
        }
    }, [direcciones, idDireccion, sucursal]);

    if (!disponible) {
        return (
            <div className="flex h-72 items-center justify-center rounded-lg border border-gray-300 bg-gray-50 p-4 text-center text-sm text-gray-500 dark:border-gray-700 dark:bg-gray-800">
                No pudimos cargar el mapa. Puedes elegir tu dirección en la lista.
            </div>
        );
    }

    return <div ref={contenedor} className="relative z-0 h-72 w-full rounded-lg border border-gray-300 dark:border-gray-700" />;
}
