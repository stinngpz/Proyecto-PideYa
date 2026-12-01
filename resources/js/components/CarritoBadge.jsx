import { useEffect, useState } from 'react';
import { peticion } from '../carrito/api';

export default function CarritoBadge({ url }) {
    const [cantidad, setCantidad] = useState(0);

    useEffect(() => {
        let activo = true;

        peticion(url).then((r) => {
            if (activo && r.ok) setCantidad(r.datos.carrito?.cantidad ?? 0);
        });

        const alCambiar = (evento) => setCantidad(evento.detail.cantidad);
        window.addEventListener('carrito:actualizado', alCambiar);

        return () => {
            activo = false;
            window.removeEventListener('carrito:actualizado', alCambiar);
        };
    }, [url]);

    if (cantidad < 1) return null;

    return (
        <span className="absolute -top-1.5 -right-1.5 rounded-full bg-[#76BB20] px-1.5 text-xs font-bold text-white">
            {cantidad > 99 ? '99+' : cantidad}
        </span>
    );
}
