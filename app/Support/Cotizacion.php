<?php

namespace App\Support;

use App\Models\Carrito;
use App\Models\ConfiguracionTarifa;
use App\Models\Cupon;
use App\Models\Direccion;
use App\Models\Oferta;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class Cotizacion
{
    public const FACTOR_ISV = 1.15;

    private const MIN_POR_KM = 3;

    public static function distanciaKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $radio = 6371;
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return 2 * $radio * asin(min(1, sqrt($a)));
    }

    public static function lineas(Carrito $carrito): array
    {
        $carrito->loadMissing(['items.comercioProducto.producto', 'items.opciones']);

        $precios = DB::table('opciones_producto')
            ->whereIn('id_opcion', $carrito->items->flatMap->opciones->pluck('id_opcion'))
            ->get(['id_opcion', 'nombre', 'precio_adicional'])
            ->keyBy('id_opcion');

        return $carrito->items->map(function ($item) use ($precios) {
            $opciones = $item->opciones->map(fn ($o) => [
                'id'     => $o->id_opcion,
                'nombre' => $precios[$o->id_opcion]->nombre ?? '',
                'precio' => (float) ($precios[$o->id_opcion]->precio_adicional ?? 0),
            ])->values()->all();

            $precioBase = (float) $item->comercioProducto->precio;
            $unitario = $precioBase + array_sum(array_column($opciones, 'precio'));

            return [
                'id_comercio_producto' => $item->id_comercio_producto,
                'nombre'      => $item->comercioProducto->producto?->nombre ?? 'Producto',
                'cantidad'    => (int) $item->cantidad,
                'precio_base' => $precioBase,
                'unitario'    => $unitario,
                'subtotal'    => round($unitario * $item->cantidad, 2),
                'opciones'    => $opciones,
                'notas'       => $item->notas_comercio,
                'disponible'  => (bool) $item->comercioProducto->esta_disponible,
            ];
        })->values()->all();
    }

    public static function calcular(Carrito $carrito, Direccion $direccion, float $propina = 0, ?User $cliente = null, ?string $codigo = null): array
    {
        $carrito->loadMissing('comercio.tipo');
        $lineas = self::lineas($carrito);

        if (empty($lineas)) {
            throw new \DomainException('Tu carrito está vacío.');
        }

        $sucursales = $carrito->comercio->sucursales()->where('esta_activa', true)->with(['zona', 'horarios'])->get();

        if ($sucursales->isEmpty()) {
            throw new \DomainException('Este comercio no tiene sucursales activas en este momento.');
        }

        $elegida = $sucursales
            ->map(fn ($s) => [
                'sucursal' => $s,
                'km'       => self::distanciaKm((float) $direccion->latitud_envio, (float) $direccion->longitud_envio, (float) $s->latitud, (float) $s->longitud),
                'abierta'  => $s->estaAbierta(),
            ])
            ->sortBy([['abierta', 'desc'], ['km', 'asc']])
            ->first();

        $sucursal = $elegida['sucursal'];
        $km = round($elegida['km'], 2);

        $tarifa = ConfiguracionTarifa::paraCiudad($sucursal->zona?->id_ciudad);

        if ($tarifa && $tarifa->excedeDistancia($km)) {
            throw new \DomainException(sprintf(
                'Tu dirección queda a %s km de la sucursal más cercana y el máximo de entrega es %s km.',
                number_format($km, 1),
                number_format((float) $tarifa->distancia_maxima_km, 1)
            ));
        }

        $envio = $tarifa ? $tarifa->costoEnvio($km) : (float) $carrito->comercio->costo_delivery_base;

        $subtotal = round(array_sum(array_column($lineas, 'subtotal')), 2);

        $codigo = $codigo ? mb_strtoupper(trim($codigo)) : null;

        // Se aplica la oferta que más le ahorra al cliente (una con código solo si lo escribió)
        $mejor = Oferta::mejorPara($carrito->id_comercio, $lineas, $subtotal, $codigo);
        $descuentoOferta = $mejor['monto'] ?? 0.0;

        // Encima de la oferta puede ir un cupón de la tabla cupones
        $cupon = $codigo ? self::cupon($codigo, $carrito->id_comercio, $mejor, $lineas, $subtotal - $descuentoOferta) : null;
        $descuento = round($descuentoOferta + ($cupon['monto'] ?? 0), 2);

        // Ley del Adulto Mayor: solo en restaurantes y cafeterías, sobre la comida (no el envío ni la propina)
        $porcentajeEdad = $cliente && $carrito->comercio->tipo?->grupo === 'restaurante' ? $cliente->porcentajeTerceraEdad() : 0;
        $descuentoEdad = round(($subtotal - $descuento) * $porcentajeEdad / 100, 2);
        $neto = max(0, $subtotal - $descuento - $descuentoEdad);

        $base = round($neto / self::FACTOR_ISV, 2);
        $isv = round($neto - $base, 2);
        $propina = round(max(0, $propina), 2);

        return [
            'lineas'          => $lineas,
            'subtotal'        => $subtotal,
            'base_gravada'    => $base,
            'isv'             => $isv,
            'descuento'       => $descuento,
            'descuento_oferta' => $descuentoOferta,
            'cupon'           => $cupon,
            'oferta'          => $mejor ? [
                'id'       => $mejor['oferta']->id_oferta,
                'nombre'   => $mejor['oferta']->nombre,
                'etiqueta' => $mejor['oferta']->etiqueta(),
            ] : null,
            'descuento_tercera_edad'  => $descuentoEdad,
            'porcentaje_tercera_edad' => $porcentajeEdad,
            'tarifa_envio'    => $envio,
            'propina'         => $propina,
            'total'           => round($neto + $envio + $propina, 2),
            'distancia_km'    => $km,
            'pago_repartidor' => $tarifa ? $tarifa->pagoRepartidor($km) : 0.0,
            'eta_minutos'     => (int) $carrito->comercio->tiempo_promedio_min + (int) round($km * self::MIN_POR_KM),
            'envio_detalle'   => $tarifa ? [
                'tarifa_base'   => (float) $tarifa->tarifa_base,
                'km_incluidos'  => (float) $tarifa->km_incluidos,
                'km_cobrados'   => round(max(0, $km - (float) $tarifa->km_incluidos), 2),
                'costo_por_km'  => (float) $tarifa->costo_por_km,
            ] : null,
            // Todas las del comercio para el mapa; 'sucursal' es la que atiende este pedido
            'sucursales'      => $sucursales->map(fn ($s) => [
                'id'       => $s->id_sucursal,
                'nombre'   => $s->nombre,
                'latitud'  => (float) $s->latitud,
                'longitud' => (float) $s->longitud,
            ])->values()->all(),
            'sucursal'        => [
                'id'        => $sucursal->id_sucursal,
                'nombre'    => $sucursal->nombre,
                'direccion' => $sucursal->direccion,
                'latitud'   => (float) $sucursal->latitud,
                'longitud'  => (float) $sucursal->longitud,
                'abierta'   => $elegida['abierta'],
            ],
        ];
    }

    // Revisa el código que escribió el cliente: puede ser una oferta con código o un cupón
    private static function cupon(string $codigo, int $idComercio, ?array $mejor, array $lineas, float $base): array
    {
        $resultado = ['codigo' => $codigo, 'id' => null, 'monto' => 0.0, 'nombre' => null, 'error' => null];

        // Oferta con código: si ya quedó aplicada, el código solo sirvió para activarla
        if ($mejor && $mejor['oferta']->codigo_cupon === $codigo) {
            return ['nombre' => $mejor['oferta']->nombre] + $resultado;
        }

        $ofertaConCodigo = Oferta::vigentes()->where('codigo_cupon', $codigo)
            ->where(fn ($q) => $q->where('id_comercio', $idComercio)->orWhereNull('id_comercio'))
            ->with('ofertaProductos')
            ->first();

        if ($ofertaConCodigo) {
            $resultado['nombre'] = $ofertaConCodigo->nombre;
            $resultado['error'] = $ofertaConCodigo->montoPara($lineas, $base + ($mejor['monto'] ?? 0)) > 0
                ? 'Ya tienes aplicada una oferta que te ahorra más que ' . $codigo . '.'
                : 'El código ' . $codigo . ' es para compras desde L ' . number_format((float) $ofertaConCodigo->monto_minimo, 2) . '.';

            return $resultado;
        }

        $modelo = Cupon::where('codigo', $codigo)->first();

        if (!$modelo || !$modelo->vigente()) {
            return ['error' => 'El cupón ' . $codigo . ' no existe, ya venció o se agotó.'] + $resultado;
        }

        $monto = $modelo->montoPara($base);
        if ($monto <= 0) {
            return ['error' => 'El cupón ' . $codigo . ' es para compras desde L ' . number_format((float) $modelo->monto_minimo, 2) . '.'] + $resultado;
        }

        return ['id' => $modelo->id_cupon, 'monto' => $monto, 'nombre' => $modelo->descripcion ?: $modelo->etiqueta()] + $resultado;
    }
}
