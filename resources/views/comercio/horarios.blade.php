@extends('layouts.panel')

@section('titulo', 'PideYa - Horarios')

@section('contenido')
<div class="space-y-6">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Horarios y estado de tus locales</h1>
        <p class="mt-1 text-sm text-gray-500">
            Los clientes solo pueden pedir en el horario que marques. Si necesitas cerrar un rato, usa "Cerrar local".
        </p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    @forelse ($sucursales as $sucursal)
        @php $horario = $sucursal->horarios->keyBy('dia_semana'); @endphp

        <div class="rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-semibold text-gray-800 dark:text-white">{{ $sucursal->nombre }}</h2>
                    <p class="text-xs text-gray-500">{{ $sucursal->zona?->nombre }} · {{ $sucursal->direccion }}</p>
                </div>
                <div class="flex items-center gap-3">
                    @if (!$sucursal->esta_activa)
                        <span class="rounded-full bg-gray-100 px-3 py-1 text-xs font-semibold text-gray-600">Cerrada temporalmente</span>
                    @elseif ($sucursal->estaAbierta())
                        <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-semibold text-green-800">Abierta ahora</span>
                    @else
                        <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-semibold text-red-700">Fuera de horario</span>
                    @endif

                    <form data-fetch data-metodo="PATCH" action="{{ route('sucursales.estado', $sucursal->id_sucursal) }}"
                          @if ($sucursal->esta_activa) data-confirmar="¿Cerrar {{ $sucursal->nombre }}? No recibirá pedidos hasta que la vuelvas a abrir." @endif>
                        @csrf
                        <button class="rounded-lg border px-3 py-1.5 text-sm font-semibold {{ $sucursal->esta_activa ? 'border-red-200 text-red-600' : 'border-green-200 text-[#459361]' }}">
                            {{ $sucursal->esta_activa ? 'Cerrar local' : 'Abrir local' }}
                        </button>
                    </form>
                </div>
            </div>

            <form data-fetch data-metodo="PUT" action="{{ route('comercio.horarios.guardar', $sucursal->id_sucursal) }}"
                  x-data="{ copiar() {
                      const filas = $el.querySelectorAll('[data-dia]');
                      const base = filas[0];
                      filas.forEach(function (fila) {
                          fila.querySelector('[data-abierto]').checked = base.querySelector('[data-abierto]').checked;
                          fila.querySelector('[data-apertura]').value = base.querySelector('[data-apertura]').value;
                          fila.querySelector('[data-cierre]').value = base.querySelector('[data-cierre]').value;
                      });
                  } }"
                  class="mt-4">
                @csrf
                <div class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($dias as $clave => $nombre)
                        @php $dia = $horario->get($clave); @endphp
                        <div data-dia class="grid grid-cols-[7rem_1fr] items-center gap-3 py-2 sm:grid-cols-[9rem_1fr_1fr]">
                            <label class="flex items-center gap-2 text-sm font-medium dark:text-gray-300">
                                <input type="checkbox" data-abierto name="dias[{{ $clave }}][abierto]" value="1" @checked($dia)>
                                {{ $nombre }}
                            </label>
                            <div class="col-span-1 flex items-center gap-2 text-sm sm:col-span-2">
                                <input type="time" data-apertura name="dias[{{ $clave }}][apertura]"
                                       value="{{ $dia ? substr($dia->hora_apertura, 0, 5) : '08:00' }}"
                                       class="rounded-lg border border-gray-300 px-2 py-1 dark:bg-gray-900 dark:text-white">
                                <span class="text-gray-500">a</span>
                                <input type="time" data-cierre name="dias[{{ $clave }}][cierre]"
                                       value="{{ $dia ? substr($dia->hora_cierre, 0, 5) : '20:00' }}"
                                       class="rounded-lg border border-gray-300 px-2 py-1 dark:bg-gray-900 dark:text-white">
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-4">
                    <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Guardar horario</button>
                    <a href="#" @click.prevent="copiar()" class="text-sm font-semibold text-[#459361] hover:underline">Copiar el lunes a todos los días</a>
                </div>
                <p class="mt-2 text-xs text-gray-500">Los días sin marcar quedan cerrados. Si cierras después de medianoche, pon la hora de cierre del día siguiente (por ejemplo 18:00 a 02:00).</p>
            </form>
        </div>
    @empty
        <div class="rounded-2xl border border-gray-200 bg-white p-5 text-sm text-gray-500 shadow-sm dark:border-gray-700 dark:bg-gray-800">
            Primero agrega una sucursal. <a href="{{ route('sucursales.index') }}" class="font-semibold text-[#459361] hover:underline">Ir a Sucursales</a>
        </div>
    @endforelse
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
