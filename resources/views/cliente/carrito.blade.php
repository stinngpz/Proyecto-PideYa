@extends('layouts.cliente')

@section('titulo', 'PideYa - Mi carrito')

@section('contenido')
    <div data-react="Carrito" data-props="{{ json_encode([
        'urls' => [
            'carrito'        => url('/carrito'),
            'cotizar'        => route('checkout.cotizar'),
            'checkout'       => route('checkout'),
            'direcciones'    => route('direcciones.lista'),
            'nuevaDireccion' => route('direcciones.index'),
            'inicio'         => url('/cliente'),
        ],
        'invitado' => auth()->guest(),
    ]) }}">
        <p class="p-6 text-sm text-gray-500">Cargando tu carrito...</p>
    </div>
@endsection
