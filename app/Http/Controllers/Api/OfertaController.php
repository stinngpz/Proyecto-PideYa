<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Oferta;

// Promociones vigentes para la sección "Ofertas" de la tienda
class OfertaController extends Controller
{
    public function index()
    {
        return Oferta::vigentes()
            // Las de la plataforma (sin comercio) o las de comercios que el cliente puede ver
            ->where(fn ($q) => $q->whereNull('id_comercio')
                ->orWhereHas('comercio', fn ($c) => $c->where('estado_aprobacion', 'aprobado')->where('esta_activado', true)))
            ->with(['comercio.tipo', 'ofertaProductos.comercioProducto.producto'])
            ->get()
            ->sortByDesc(fn ($o) => $o->tipo_descuento === 'porcentaje' ? 1000 + (float) $o->descuento : (float) $o->descuento)
            ->take(12)
            ->map(function (Oferta $o) {
                $producto = $o->ofertaProductos->first()?->comercioProducto;
                $foto = $producto?->foto ?? $producto?->producto?->foto;

                return [
                    'id'        => $o->id_oferta,
                    'nombre'    => $o->nombre,
                    'etiqueta'  => $o->etiqueta(),
                    // Si tiene código, el cliente lo escribe en el checkout para activarla
                    'codigo'    => $o->codigo_cupon,
                    'minimo'    => (float) $o->monto_minimo,
                    'hasta'     => $o->fecha_fin->format('d/m'),
                    'productos' => $o->ofertaProductos->count(),
                    'foto'      => $foto ? asset('storage/' . $foto) : null,
                    'comercio'  => $o->comercio ? [
                        'id'     => $o->comercio->id_comercio,
                        'nombre' => $o->comercio->nombre,
                        'tipo'   => $o->comercio->tipo?->nombre,
                        'logo'   => $o->comercio->logo ? asset('storage/' . $o->comercio->logo) : null,
                    ] : null,
                ];
            })
            ->values();
    }
}
