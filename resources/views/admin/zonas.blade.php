@extends('layouts.panel')

@section('titulo', 'PideYa - Ciudades y zonas')

@section('contenido')
<div class="space-y-6">
    <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Ciudades y zonas</h1>

    <p id="aviso" class="hidden rounded-lg bg-green-100 px-4 py-3 text-sm font-semibold text-green-800"></p>
    <div id="errores" class="hidden rounded-lg bg-red-50 px-4 py-3 text-sm text-red-700"></div>

    {{-- Ciudades --}}
    <div class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-gray-800 dark:text-white">Ciudades</h2>
            <form data-fetch action="{{ route('admin.ciudades.store') }}" class="flex gap-2">
                @csrf
                <input type="text" name="nombre" maxlength="80" required placeholder="San Pedro Sula"
                       class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
                <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Agregar ciudad</button>
            </form>
        </div>
        <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($ciudades as $ciudad)
                @php $fc = 'ciudad-' . $ciudad->id_ciudad; @endphp
                <div class="flex items-center gap-3 rounded-xl border border-gray-200 px-3 py-2 dark:border-gray-700 {{ $ciudad->activo ? '' : 'opacity-60' }}">
                    <input type="text" name="nombre" form="{{ $fc }}" value="{{ $ciudad->nombre }}" maxlength="80" required
                           class="min-w-0 flex-1 rounded-lg border border-transparent px-2 py-1 text-sm font-medium text-gray-800 hover:border-gray-300 focus:border-gray-300 dark:bg-transparent dark:text-white">
                    <span class="shrink-0 text-xs text-gray-500">{{ $ciudad->zonas_count }} zonas</span>
                    <form id="{{ $fc }}" data-fetch data-metodo="PUT" action="{{ route('admin.ciudades.update', $ciudad) }}">
                        @csrf
                        <button class="text-sm font-semibold text-[#459361]">Guardar</button>
                    </form>
                    <form data-fetch data-metodo="PATCH" action="{{ route('admin.ciudades.alternar', $ciudad) }}">
                        @csrf
                        <button class="text-sm font-semibold {{ $ciudad->activo ? 'text-orange-600' : 'text-[#459361]' }}">{{ $ciudad->activo ? 'Desactivar' : 'Activar' }}</button>
                    </form>
                    @if ($ciudad->zonas_count === 0)
                        <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar {{ $ciudad->nombre }}?" action="{{ route('admin.ciudades.destroy', $ciudad) }}">
                            @csrf
                            <button class="text-sm font-semibold text-red-600">Eliminar</button>
                        </form>
                    @endif
                </div>
            @endforeach
        </div>
    </div>

    {{-- Nueva zona --}}
    <form data-fetch action="{{ route('admin.zonas.store') }}"
          class="grid gap-4 rounded-2xl border border-gray-200 bg-white p-5 shadow-sm sm:grid-cols-[1fr_1fr_auto] sm:items-end dark:border-gray-700 dark:bg-gray-800">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Ciudad</label>
            <select name="id_ciudad" required class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white">
                @foreach ($ciudades as $ciudad)
                    <option value="{{ $ciudad->id_ciudad }}" @selected(request('ciudad') == $ciudad->id_ciudad)>{{ $ciudad->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium dark:text-gray-300">Nombre de la zona</label>
            <input type="text" name="nombre" maxlength="80" required placeholder="Colonia Kennedy"
                   class="w-full rounded-lg border border-gray-300 px-3 py-2 dark:bg-gray-900 dark:text-white">
        </div>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Agregar zona</button>
    </form>

    {{-- Filtro por ciudad --}}
    <form method="GET" class="flex gap-3">
        <select name="ciudad" class="rounded-lg border border-gray-300 px-3 py-2 text-sm dark:bg-gray-900 dark:text-white">
            <option value="">Todas las ciudades</option>
            @foreach ($ciudades as $ciudad)
                <option value="{{ $ciudad->id_ciudad }}" @selected(request('ciudad') == $ciudad->id_ciudad)>{{ $ciudad->nombre }}</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-[#022c22] px-4 py-2 text-sm font-semibold text-white">Filtrar</button>
    </form>

    <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
        <table class="w-full text-left text-sm text-gray-700 dark:text-gray-300">
            <thead class="bg-gray-50 text-xs uppercase dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3">Zona</th>
                    <th class="px-4 py-3">Ciudad</th>
                    <th class="px-4 py-3">En uso</th>
                    <th class="px-4 py-3">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($zonas as $zona)
                    <tr class="border-t border-gray-200 dark:border-gray-700">
                        <td class="px-4 py-3">
                            <input type="text" name="nombre" form="editar-{{ $zona->id_zona }}" value="{{ $zona->nombre }}" maxlength="80" required
                                   class="w-full min-w-40 rounded-lg border border-gray-300 px-2 py-1 dark:bg-gray-900 dark:text-white">
                        </td>
                        <td class="px-4 py-3">
                            <select name="id_ciudad" form="editar-{{ $zona->id_zona }}"
                                    class="rounded-lg border border-gray-300 px-2 py-1 dark:bg-gray-900 dark:text-white">
                                @foreach ($ciudades as $ciudad)
                                    <option value="{{ $ciudad->id_ciudad }}" @selected($zona->id_ciudad == $ciudad->id_ciudad)>{{ $ciudad->nombre }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td class="px-4 py-3 text-xs text-gray-500">
                            {{ $zona->sucursales_count }} sucursales · {{ $zona->direcciones_count }} direcciones · {{ $zona->repartidores_count }} repartidores
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex gap-3 font-semibold">
                                <form id="editar-{{ $zona->id_zona }}" data-fetch data-metodo="PUT"
                                      action="{{ route('admin.zonas.update', $zona) }}">
                                    @csrf
                                    <button class="text-[#459361]">Guardar</button>
                                </form>
                                <form data-fetch data-metodo="DELETE" data-confirmar="¿Eliminar la zona {{ $zona->nombre }}?"
                                      action="{{ route('admin.zonas.destroy', $zona) }}">
                                    @csrf
                                    <button class="text-red-600">Eliminar</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="px-4 py-6 text-center text-gray-500">No hay zonas registradas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="flex items-center justify-between text-sm text-gray-600 dark:text-gray-300">
        <span>Página {{ $zonas->currentPage() }} de {{ $zonas->lastPage() }}</span>
        <div class="flex gap-4">
            @if ($zonas->previousPageUrl())
                <a href="{{ $zonas->previousPageUrl() }}" class="font-semibold text-[#459361]">Anterior</a>
            @endif
            @if ($zonas->nextPageUrl())
                <a href="{{ $zonas->nextPageUrl() }}" class="font-semibold text-[#459361]">Siguiente</a>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
@include('admin.partials.formularios')
@endpush
