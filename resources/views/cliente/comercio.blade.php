@extends('layouts.cliente')

@section('titulo', $comercio->nombre . ' · PideYa')

@section('contenido')
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">

    <div data-react="Vitrina"
         data-props="{{ json_encode(['comercioId' => $comercio->id_comercio, 'rol' => auth()->user()?->rol]) }}">
        <p class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">Cargando {{ $comercio->nombre }}...</p>
    </div>
@endsection

@push('scripts')
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
@endpush
