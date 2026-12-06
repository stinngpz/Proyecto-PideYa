@extends('layouts.panel')

@section('titulo', 'PideYa - Descuento tercera edad')

@section('contenido')
<div class="space-y-4">
    <div>
        <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Descuento de tercera edad</h1>
        <p class="mt-1 text-sm text-gray-500">Revisa que la foto de la identidad coincida con el número y la fecha de nacimiento. 25 % de 60 a 79 años, 35 % desde los 80.</p>
    </div>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    <form method="GET" class="flex gap-3">
        <select name="estado" class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
            @foreach (['pendiente' => 'Pendientes', 'aprobado' => 'Aprobados', 'rechazado' => 'Rechazados'] as $valor => $texto)
                <option value="{{ $valor }}" @selected(request('estado', 'pendiente') === $valor)>{{ $texto }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-900">
                <tr>
                    <th class="px-4 py-3">Cliente</th>
                    <th class="px-4 py-3">Identidad</th>
                    <th class="px-4 py-3">Nacimiento</th>
                    <th class="px-4 py-3">Edad</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($clientes as $c)
                    <tr class="border-t border-gray-100 align-top dark:border-gray-700" x-data="{ rechazar: false }">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $c->nombre }} {{ $c->apellido }}</p>
                            <p class="text-xs text-gray-500">{{ $c->correo }}</p>
                        </td>
                        <td class="px-4 py-3">
                            {{ substr($c->dni, 0, 4) }}-{{ substr($c->dni, 4, 4) }}-{{ substr($c->dni, 8) }}
                            <a href="{{ route('admin.tercera_edad.identidad', $c->id_usuario) }}" target="_blank" class="block text-xs font-semibold text-[#459361]">Ver foto</a>
                        </td>
                        <td class="px-4 py-3">{{ $c->fecha_nacimiento?->format('d/m/Y') }}</td>
                        <td class="px-4 py-3">
                            {{ $c->edad() }} años
                            <span class="block text-xs text-gray-500">{{ $c->edad() >= 80 ? '35 %' : '25 %' }}</span>
                        </td>
                        <td class="px-4 py-3">
                            @if ($c->tercera_edad_estado === 'pendiente')
                                <div class="flex gap-3 font-semibold" x-show="!rechazar">
                                    <form data-fetch data-metodo="PATCH" action="{{ route('admin.tercera_edad.resolver', $c->id_usuario) }}">
                                        @csrf
                                        <input type="hidden" name="estado" value="aprobado">
                                        <button class="text-[#459361]">Aprobar</button>
                                    </form>
                                    <button type="button" @click="rechazar = true" class="text-red-600">Rechazar</button>
                                </div>
                                <form x-show="rechazar" x-cloak data-fetch data-metodo="PATCH" action="{{ route('admin.tercera_edad.resolver', $c->id_usuario) }}" class="space-y-2">
                                    @csrf
                                    <input type="hidden" name="estado" value="rechazado">
                                    <input name="motivo" maxlength="255" placeholder="Motivo (ej. la foto no se lee)" class="w-full rounded-lg border border-gray-300 px-2 py-1 text-sm dark:bg-gray-900">
                                    <button class="rounded-lg bg-red-600 px-3 py-1 text-xs font-semibold text-white">Confirmar rechazo</button>
                                </form>
                            @else
                                <span class="text-xs text-gray-500">{{ ucfirst($c->tercera_edad_estado) }}{{ $c->tercera_edad_motivo ? ': ' . $c->tercera_edad_motivo : '' }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="px-4 py-6 text-center text-gray-500">No hay solicitudes en este estado.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $clientes->links() }}
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
