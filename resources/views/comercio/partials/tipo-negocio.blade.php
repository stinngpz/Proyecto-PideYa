{{-- Tipo de negocio como en PedidosYa: primero Restaurante o Tienda,
     y luego las categorías de comida (restaurante) o el tipo de tienda.
     Recibe: $tipos, $especialidades, $seleccion = ['grupo', 'tipo', 'especialidades'], $campo --}}
@php
    $restaurante = $tipos->firstWhere('grupo', 'restaurante');
    $tiendas = $tipos->where('grupo', 'tienda')->sortBy('nombre');
@endphp

<div x-data="{
        grupo: @js($seleccion['grupo'] ?? ''),
        elegidas: @js(array_map('intval', $seleccion['especialidades'] ?? [])),
        abierta: false,
        opciones: @js($especialidades->map(fn ($e) => ['id' => $e->id_especialidad, 'nombre' => $e->nombre])->values()),
        nombre(id) { return this.opciones.find(o => o.id === id)?.nombre },
        alternar(id) {
            this.elegidas = this.elegidas.includes(id)
                ? this.elegidas.filter(e => e !== id)
                : [...this.elegidas, id];
        },
     }" class="space-y-3">

    <div>
        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Tipo de negocio</label>
        <select name="grupo" x-model="grupo" class="{{ $campo }}">
            <option value="" disabled>Elige una opción</option>
            @foreach (\App\Models\TipoComercio::GRUPOS as $clave => $texto)
                <option value="{{ $clave }}">{{ $texto }}</option>
            @endforeach
        </select>
        @error('grupo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- Restaurante: categorías de comida, se pueden elegir varias --}}
    <div x-show="grupo === 'restaurante'" x-cloak>
        <input type="hidden" name="id_tipo_comercio" value="{{ $restaurante?->id_tipo_comercio }}" :disabled="grupo !== 'restaurante'">
        <template x-for="id in elegidas" :key="id">
            <input type="hidden" name="especialidades[]" :value="id" :disabled="grupo !== 'restaurante'">
        </template>

        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Categoría</label>
        <div class="relative" @click.outside="abierta = false">
            <button type="button" @click="abierta = !abierta"
                    class="{{ $campo }} flex min-h-11 flex-wrap items-center gap-2 text-left">
                <template x-for="id in elegidas" :key="id">
                    <span class="flex items-center gap-1 rounded-full border border-gray-300 bg-white px-3 py-0.5 text-sm dark:bg-gray-800">
                        <span x-text="nombre(id)"></span>
                        <span role="button" @click.stop="alternar(id)" class="text-gray-400 hover:text-red-600" aria-label="Quitar">✕</span>
                    </span>
                </template>
                <span x-show="elegidas.length === 0" class="text-gray-400">Elige qué tipo de comida vendes</span>
                <span class="ms-auto text-gray-400" x-text="abierta ? '▲' : '▼'"></span>
            </button>

            <div x-show="abierta" x-cloak
                 class="absolute z-30 mt-1 max-h-60 w-full overflow-y-auto rounded-lg border border-gray-200 bg-white py-1 shadow-lg dark:border-gray-700 dark:bg-gray-800">
                <template x-for="opcion in opciones" :key="opcion.id">
                    <button type="button" @click="alternar(opcion.id)"
                            :class="elegidas.includes(opcion.id) ? 'bg-[#F0E7E2] font-semibold dark:bg-gray-700' : ''"
                            class="flex w-full items-center justify-between px-4 py-2 text-left text-sm hover:bg-gray-50 dark:text-white dark:hover:bg-gray-700">
                        <span x-text="opcion.nombre"></span>
                        <span x-show="elegidas.includes(opcion.id)" class="text-[#459361]">✓</span>
                    </button>
                </template>
            </div>
        </div>
        <p class="mt-1 text-xs text-gray-500">Puedes elegir hasta 5.</p>
        @error('especialidades') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- Tienda: qué tipo de tienda es --}}
    <div x-show="grupo === 'tienda'" x-cloak>
        <label class="mb-1 block text-sm font-medium dark:text-gray-300">Tipo de tienda</label>
        <select name="id_tipo_comercio" :disabled="grupo !== 'tienda'" class="{{ $campo }}">
            @foreach ($tiendas as $tipo)
                <option value="{{ $tipo->id_tipo_comercio }}" @selected(($seleccion['tipo'] ?? null) == $tipo->id_tipo_comercio)>{{ $tipo->nombre }}</option>
            @endforeach
        </select>
    </div>
    @error('id_tipo_comercio') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
