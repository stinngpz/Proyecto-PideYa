@extends('layouts.cliente')

@section('titulo', 'PideYa - Checkout')

@section('contenido')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <div data-react="Checkout" data-props="{{ json_encode([
        'urls' => [
            'carrito'        => url('/carrito'),
            'cotizar'        => route('checkout.cotizar'),
            'confirmar'      => route('checkout.confirmar'),
            'direcciones'    => route('direcciones.lista'),
            'nuevaDireccion' => route('direcciones.index'),
            'carritoPagina'  => route('carrito.pagina'),
            'inicio'         => url('/cliente'),
            'misPedidos'     => url('/mis-pedidos'),
        ],
    ]) }}">
        <p class="p-6 text-sm text-gray-500">Cargando checkout...</p>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush
