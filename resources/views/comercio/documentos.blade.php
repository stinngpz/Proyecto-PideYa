@extends('layouts.panel')

@section('titulo', 'PideYa - Documentos')

@php
    $aprobado = $comercio->estado_aprobacion === 'aprobado';
    $documentos = [
        'rtn'       => ['Constancia de RTN', 'Foto o captura clara de la constancia del negocio.'],
        'identidad' => ['Identidad del propietario', 'Ambos lados de la identidad en una sola imagen.'],
    ];
@endphp

@section('contenido')
<div class="mx-auto max-w-3xl space-y-6">
    <div>
        <a href="{{ route('comercio.tablero') }}" class="text-sm font-semibold text-[#459361] hover:underline">← Volver al tablero</a>
        <h1 class="mt-2 text-xl font-semibold text-gray-800 dark:text-white">Documentos</h1>
        <p class="mt-1 text-sm text-gray-500">PideYa los usa para validar tu negocio. Solo los ve el administrador.</p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <form data-fetch action="{{ route('comercio.documentos.guardar') }}" enctype="multipart/form-data"
          class="space-y-5 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        @csrf

        <div class="grid gap-5 sm:grid-cols-2">
            @foreach ($documentos as $tipo => [$titulo, $ayuda])
                <div class="space-y-2 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                    <div class="flex items-center justify-between">
                        <p class="font-semibold text-gray-800 dark:text-white">{{ $titulo }}</p>
                        @if ($comercio->{'documento_' . $tipo})
                            <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800">Subido</span>
                        @else
                            <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800">Pendiente</span>
                        @endif
                    </div>

                    @if ($aprobado)
                        <a href="{{ route('comercio.documento', $tipo) }}" target="_blank" class="text-sm font-semibold text-[#459361] hover:underline">Ver documento</a>
                    @else
                        @include('comercio.partials.archivo', [
                            'nombre'   => 'documento_' . $tipo,
                            'etiqueta' => '',
                            'ayuda'    => $ayuda,
                            'actual'   => $comercio->{'documento_' . $tipo} ? route('comercio.documento', $tipo) : null,
                            'forma'    => 'banda',
                        ])
                    @endif
                </div>
            @endforeach
        </div>

        @if (!$comercio->terminos_aceptados_at)
            <label class="flex items-start gap-2 text-sm dark:text-gray-300">
                <input type="checkbox" name="terminos" value="1" class="mt-1">
                <span>Acepto los términos y condiciones para comercios afiliados, incluida la comisión de PideYa por cada venta.</span>
            </label>
        @endif

        @if ($aprobado)
            <p class="rounded-lg bg-green-50 px-3 py-2 text-sm text-green-800">Tu comercio ya fue aprobado. Para cambiar un documento, contacta a soporte.</p>
        @else
            <button class="rounded-lg bg-[#022c22] px-5 py-2 text-sm font-semibold text-white">Enviar y continuar</button>
        @endif
    </form>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
