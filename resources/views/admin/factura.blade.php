<!DOCTYPE html>
<html lang="es">
<head>
    @php $tirilla = request('formato') === 'tirilla'; @endphp
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Factura {{ $factura->numeroFormateado() }}</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <style>
        body { font-family: Arial, sans-serif; color: #1f2937; max-width: 720px; margin: 24px auto; padding: 0 16px; font-size: 14px; }
        h1 { margin: 0; font-size: 22px; }
        .fila { display: flex; justify-content: space-between; gap: 16px; }
        .caja { border: 1px solid #d1d5db; border-radius: 8px; padding: 12px; margin-top: 16px; }
        table { width: 100%; border-collapse: collapse; margin-top: 16px; }
        th, td { padding: 6px 4px; border-bottom: 1px solid #e5e7eb; text-align: left; }
        td.num, th.num { text-align: right; }
        .total td { font-weight: bold; font-size: 16px; }
        .gris { color: #6b7280; font-size: 12px; }
        .anulada { color: #b91c1c; font-weight: bold; font-size: 20px; text-align: center; border: 2px solid #b91c1c; padding: 8px; margin-top: 16px; }
        .acciones { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; margin-top: 20px; }
        .acciones a { color: #459361; font-weight: bold; }
        button { padding: 8px 16px; background: #022c22; color: #fff; border: 0; border-radius: 8px; cursor: pointer; }
        @media print { .acciones { display: none; } }

        /* Tirilla térmica de 80 mm: una sola columna, como un recibo */
        body.tirilla { max-width: 72mm; margin: 0 auto; padding: 4mm; font-family: 'Courier New', monospace; font-size: 11px; color: #000; }
        .tirilla .fila { display: block; text-align: center; }
        .tirilla .fila > div { text-align: center !important; }
        .tirilla h1 { font-size: 14px; }
        .tirilla p { margin: 2px 0; }
        .tirilla .gris { color: #000; font-size: 10px; }
        .tirilla .caja { border: 0; border-top: 1px dashed #000; border-radius: 0; padding: 6px 0; margin-top: 8px; }
        .tirilla table { margin-top: 6px; }
        .tirilla th, .tirilla td { border-bottom: 0; padding: 2px 0; vertical-align: top; }
        .tirilla thead th { border-bottom: 1px dashed #000; }
        .tirilla .precio { display: none; }
        .tirilla .total td { border-top: 1px dashed #000; font-size: 13px; }
        .tirilla .anulada { font-size: 14px; padding: 4px; }
        .tirilla .acciones { justify-content: center; }
    </style>
    @if ($tirilla)
        <style>@page { size: 80mm auto; margin: 0; }</style>
    @endif
</head>
<body class="{{ $tirilla ? 'tirilla' : '' }}">
    @php $pedido = $factura->pedido; @endphp

    <div class="fila">
        <div>
            <h1>{{ $pedido->comercio->nombre }}</h1>
            <p class="gris">RTN: {{ $factura->rtn_comercio }}</p>
            @if ($pedido->sucursal)
                <p class="gris">{{ $pedido->sucursal->nombre }} · {{ $pedido->sucursal->direccion }}</p>
            @endif
        </div>
        <div style="text-align: right;">
            <h1>FACTURA</h1>
            <p><strong>No. {{ $factura->numeroFormateado() }}</strong></p>
            <p class="gris">Fecha: {{ $factura->fecha_emision->format('d/m/Y H:i') }}</p>
        </div>
    </div>

    @if ($factura->estado === 'anulada')
        <p class="anulada">FACTURA ANULADA</p>
    @endif

    <div class="caja">
        <p><strong>Cliente:</strong> {{ $factura->nombre_cliente }}</p>
        <p><strong>RTN cliente:</strong> {{ $factura->rtn_cliente ?: '—' }}</p>
        <p><strong>Pedido:</strong> #{{ $pedido->id_pedido }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>Cant.</th>
                <th>Descripción</th>
                <th class="num precio">Precio</th>
                <th class="num">Importe</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($pedido->detalles as $detalle)
                <tr>
                    <td>{{ $detalle->cantidad }}</td>
                    <td>
                        {{ $detalle->nombre_producto }}
                        @foreach ($detalle->opciones as $opcion)
                            <br><span class="gris">+ {{ $opcion->nombre_opcion }}</span>
                        @endforeach
                    </td>
                    <td class="num precio">L {{ number_format((float) ($detalle->precio_oferta ?? $detalle->precio_normal), 2) }}</td>
                    <td class="num">L {{ number_format((float) $detalle->subtotal_linea, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table>
        <tr><td>Subtotal productos</td><td class="num">L {{ number_format((float) $factura->importe_comida, 2) }}</td></tr>
        <tr><td>Envío</td><td class="num">L {{ number_format((float) $factura->importe_envio, 2) }}</td></tr>
        <tr><td>Descuento</td><td class="num">- L {{ number_format((float) $factura->descuento, 2) }}</td></tr>
        @if ($factura->descuento_tercera_edad > 0)
            <tr><td>Descuento tercera edad</td><td class="num">- L {{ number_format((float) $factura->descuento_tercera_edad, 2) }}</td></tr>
        @endif
        <tr><td>Importe exento</td><td class="num">L {{ number_format((float) $factura->importe_exento, 2) }}</td></tr>
        <tr><td>Importe exonerado</td><td class="num">L {{ number_format((float) $factura->importe_exonerado, 2) }}</td></tr>
        <tr><td>Importe gravado 15%</td><td class="num">L {{ number_format((float) $factura->importe_gravado_15, 2) }}</td></tr>
        <tr><td>ISV 15%</td><td class="num">L {{ number_format((float) $factura->isv_15, 2) }}</td></tr>
        <tr><td>Propina</td><td class="num">L {{ number_format((float) $factura->propina, 2) }}</td></tr>
        <tr class="total"><td>TOTAL</td><td class="num">L {{ number_format((float) $factura->total, 2) }}</td></tr>
    </table>

    <div class="caja gris">
        <p>CAI: {{ $factura->numero_cai }}</p>
        <p>Rango autorizado: {{ $factura->cai->formatear($factura->cai->rango_inicial) }} al {{ $factura->cai->formatear($factura->cai->rango_final) }}</p>
        <p>Fecha límite de emisión: {{ $factura->cai->fecha_limite_emision->format('d/m/Y') }}</p>
        <p>La factura es beneficio de todos. Exíjala.</p>
    </div>

    <div class="acciones">
        @if ($tirilla)
            <button onclick="window.print()">Imprimir tirilla</button>
            <a href="{{ request()->url() }}">Ver en hoja carta</a>
        @else
            <button onclick="window.print()">Imprimir o guardar como PDF</button>
            <a href="{{ request()->fullUrlWithQuery(['formato' => 'tirilla']) }}">Ver en tirilla (80 mm)</a>
        @endif
    </div>
</body>
</html>
