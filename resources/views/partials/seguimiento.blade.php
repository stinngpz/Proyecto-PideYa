{{-- Funciones de mapa que usan el tablero del repartidor y el pedido del cliente. Requiere Leaflet. --}}
<script>
const Seguimiento = (() => {
    const pin = (texto, fondo) => L.divIcon({
        className: '',
        html: `<div style="background:${fondo}" class="flex size-8 items-center justify-center rounded-full border-2 border-white text-sm font-bold text-white shadow-md">${texto}</div>`,
        iconSize: [32, 32],
        iconAnchor: [16, 16],
    });

    const moto = L.divIcon({
        className: '',
        html: `<div class="flex size-10 items-center justify-center rounded-full border-4 border-white bg-[#76BB20] shadow-lg">
                   <svg class="size-5 text-white" fill="currentColor" viewBox="0 0 24 24"><path d="M5 11a4 4 0 1 0 .01 0zm14 0a4 4 0 1 0 .01 0zM5 13.5a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zm14 0a1.5 1.5 0 1 1 0 3 1.5 1.5 0 0 1 0-3zM14 4h3l2.5 6.2A5.5 5.5 0 0 0 16 12l-2-4h-3l-1.6 3.2A5.5 5.5 0 0 0 7 10.1L9 6h4z"/></svg>
               </div>`,
        iconSize: [40, 40],
        iconAnchor: [20, 20],
    });

    // Haversine: distancia en línea recta sobre la Tierra (radio 6371 km)
    function distanciaKm(a, b) {
        const rad = (g) => g * Math.PI / 180;
        const dLat = rad(b.lat - a.lat);
        const dLng = rad(b.lng - a.lng);
        const h = Math.sin(dLat / 2) ** 2 + Math.cos(rad(a.lat)) * Math.cos(rad(b.lat)) * Math.sin(dLng / 2) ** 2;
        return 2 * 6371 * Math.asin(Math.sqrt(h));
    }

    // Ruta por las calles con OSRM; si no responde, línea recta con 25 km/h de promedio
    async function ruta(desde, hasta) {
        try {
            const url = `https://router.project-osrm.org/route/v1/driving/${desde.lng},${desde.lat};${hasta.lng},${hasta.lat}?overview=full&geometries=geojson`;
            const datos = await fetch(url, { signal: AbortSignal.timeout(6000) }).then((r) => r.json());
            const r = datos.routes[0];
            return {
                puntos: r.geometry.coordinates.map(([lng, lat]) => ({ lat, lng })),
                km: r.distance / 1000,
                min: r.duration / 60,
                porCalle: true,
            };
        } catch {
            const km = distanciaKm(desde, hasta);
            return { puntos: [desde, hasta], km, min: km / 25 * 60, porCalle: false };
        }
    }

    function linea(mapa, puntos, anterior, porCalle) {
        anterior?.remove();
        return L.polyline(puntos.map((p) => [p.lat, p.lng]), {
            color: '#459361',
            weight: 5,
            opacity: 0.85,
            dashArray: porCalle ? null : '8 10',
        }).addTo(mapa);
    }

    function mapa(id, puntos) {
        const m = L.map(id, { scrollWheelZoom: false });
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap' }).addTo(m);
        m.fitBounds(L.latLngBounds(puntos.map((p) => [p.lat, p.lng])), { padding: [50, 50], maxZoom: 16 });
        return m;
    }

    const textoEta = (r) => `${r.km.toFixed(1)} km · ${Math.max(1, Math.round(r.min))} min`;

    return { pin, moto, distanciaKm, ruta, linea, mapa, textoEta };
})();
</script>
