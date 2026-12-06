@extends('layouts.panel')

@section('titulo', 'PideYa - Perfil del negocio')

@php
    $campo = 'w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white';
@endphp

@section('contenido')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <a href="{{ route('comercio.tablero') }}" class="text-sm font-semibold text-[#459361] hover:underline">← Volver al tablero</a>
        <h1 class="mt-2 text-xl font-semibold text-gray-800 dark:text-white">Perfil del negocio</h1>
        <p class="mt-1 text-sm text-gray-500">Así te verán los clientes en PideYa.</p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <form data-fetch action="{{ route('comercio.configuracion.guardar') }}" enctype="multipart/form-data"
          class="space-y-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @csrf

        <div class="grid gap-5 sm:grid-cols-[auto_1fr]">
            @include('comercio.partials.archivo', [
                'nombre'   => 'logo',
                'etiqueta' => 'Logo',
                'ayuda'    => 'Cuadrado, JPG, PNG o WEBP, máximo 2 MB.',
                'actual'   => $comercio->logo ? asset('storage/' . $comercio->logo) : null,
            ])
            @include('comercio.partials.archivo', [
                'nombre'   => 'banner',
                'etiqueta' => 'Portada (opcional)',
                'ayuda'    => 'Foto horizontal de tu local o tus productos.',
                'actual'   => $comercio->banner ? asset('storage/' . $comercio->banner) : null,
                'forma'    => 'banda',
            ])
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre del negocio</label>
            <input type="text" name="nombre" value="{{ $comercio->nombre }}" maxlength="120" class="{{ $campo }}">
        </div>

        @include('comercio.partials.tipo-negocio', [
            'seleccion' => [
                'grupo'          => $comercio->tipo?->grupo ?? '',
                'tipo'           => $comercio->id_tipo_comercio,
                'especialidades' => $comercio->especialidades->pluck('id_especialidad')->all(),
            ],
        ])

        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Descripción</label>
            <textarea name="descripcion" rows="3" maxlength="500"
                      placeholder="Qué vendes y qué te hace diferente"
                      class="{{ $campo }}">{{ $comercio->descripcion }}</textarea>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Tiempo de entrega (minutos)</label>
                <input type="number" name="tiempo_promedio_min" value="{{ $comercio->tiempo_promedio_min }}" min="5" max="180" class="{{ $campo }}">
                <p class="mt-1 text-xs text-gray-500">El cliente verá "Recibes en {{ $comercio->tiempo_promedio_min }} min".</p>
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium dark:text-gray-300">Costo base de envío (L)</label>
                <input type="number" name="costo_delivery_base" value="{{ $comercio->costo_delivery_base }}" min="0" max="500" step="0.01" class="{{ $campo }}">
                <p class="mt-1 text-xs text-gray-500">Pon 0 para ofrecer envío gratis.</p>
            </div>
        </div>

        <button class="rounded-lg bg-[#022c22] px-5 py-2 text-sm font-semibold text-white">Guardar y continuar</button>
    </form>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
