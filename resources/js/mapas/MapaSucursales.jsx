import { useEffect, useRef, useState } from 'react';
import { pin } from './pin';

// El texto del globo se arma con textContent para que un nombre no pueda inyectar HTML
function globo(s) {
    const caja = document.createElement('div');
    const titulo = document.createElement('strong');
    titulo.textContent = s.nombre;
    const lugar = document.createElement('div');
    lugar.textContent = s.direccion || s.zona;
    const estado = document.createElement('div');
    estado.textContent = s.abierta ? 'Abierta ahora' : 'Cerrada ahora';
    estado.style.color = s.abierta ? '#2f6b3f' : '#6b7280';
    estado.style.fontWeight = '600';
    caja.append(titulo, lugar, estado);
    return caja;
}

export default function MapaSucursales({ sucursales }) {
    const contenedor = useRef(null);
    const mapa = useRef(null);
    const marcadores = useRef({});
    const [sinMapa, setSinMapa] = useState(false);

    useEffect(() => {
        let intentos = 0;
        let espera = null;

        // Leaflet se carga al final de la página; se espera un momento si todavía no está
        const iniciar = () => {
            const L = window.L;
            if (!L) {
                if (++intentos > 25) setSinMapa(true);
                else espera = setTimeout(iniciar, 200);
                return;
            }

            mapa.current = L.map(contenedor.current, { scrollWheelZoom: false });
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(mapa.current);

            const puntos = sucursales.map((s) => {
                const posicion = [s.latitud, s.longitud];
                marcadores.current[s.id] = L.marker(posicion, { icon: pin(L, s.abierta), title: s.nombre }).bindPopup(globo(s)).addTo(mapa.current);
                return posicion;
            });

            if (puntos.length > 1) mapa.current.fitBounds(puntos, { padding: [40, 40], maxZoom: 15 });
            else mapa.current.setView(puntos[0], 15);
            setTimeout(() => mapa.current?.invalidateSize(), 0);
        };

        iniciar();

        return () => {
            clearTimeout(espera);
            mapa.current?.remove();
            mapa.current = null;
            marcadores.current = {};
        };
    }, [sucursales]);

    const verEnMapa = (s) => {
        if (!mapa.current) return;
        mapa.current.setView([s.latitud, s.longitud], 16);
        marcadores.current[s.id]?.openPopup();
    };

    return (
        <div className="grid gap-4 lg:grid-cols-[minmax(0,1fr)_18rem]">
            {sinMapa ? (
                <div className="flex h-64 items-center justify-center rounded-2xl bg-gray-50 p-4 text-center text-sm text-gray-500 dark:bg-gray-800">
                    No pudimos cargar el mapa. Las sucursales están en la lista.
                </div>
            ) : (
                <div ref={contenedor} className="relative z-0 h-64 w-full overflow-hidden rounded-2xl border border-gray-200 lg:h-72 dark:border-gray-800" />
            )}

            <ul className="space-y-2 lg:max-h-72 lg:overflow-y-auto">
                {sucursales.map((s) => (
                    <li key={s.id}>
                        <button
                            type="button"
                            onClick={() => verEnMapa(s)}
                            className="flex w-full items-start gap-3 rounded-xl border border-gray-200 bg-white p-3 text-left transition hover:border-[#459361] dark:border-gray-800 dark:bg-gray-900"
                        >
                            <span className={`mt-1 size-2.5 shrink-0 rounded-full ${s.abierta ? 'bg-[#459361]' : 'bg-gray-400'}`} aria-hidden="true" />
                            <span className="min-w-0">
                                <span className="block truncate text-sm font-semibold text-gray-900 dark:text-white">{s.nombre}</span>
                                <span className="block truncate text-xs text-gray-500 dark:text-gray-400">{s.zona || s.direccion}</span>
                                <span className={`text-xs font-semibold ${s.abierta ? 'text-[#2f6b3f] dark:text-[#76BB20]' : 'text-gray-500'}`}>
                                    {s.abierta ? 'Abierta ahora' : 'Cerrada ahora'}
                                </span>
                            </span>
                        </button>
                    </li>
                ))}
            </ul>
        </div>
    );
}
