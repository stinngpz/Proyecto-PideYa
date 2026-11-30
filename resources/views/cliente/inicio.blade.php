@extends('layouts.cliente')

@section('titulo', 'PideYa')

@section('portada')
    <section class="bg-[#022c22] text-white dark:bg-gray-950">
        <div class="px-6 pt-16 pb-32">
            <p class="text-sm font-semibold text-[#76BB20]">DELIVERY MULTICOMERCIO</p>

            <h1 class="mt-3 text-5xl font-bold leading-tight">
                Lo que se te antoja,<br>
                <span class="text-[#76BB20]">en minutos.</span>
            </h1>

            <p class="mt-4 max-w-md text-gray-300">
                Comida, súper, farmacia y más. Pide a tus comercios favoritos y sigue tu pedido hasta tu puerta.
            </p>
        </div>
    </section>
@endsection

@section('contenido')
    <div x-data="inicioComercios" x-init="cargar()">

        <h2 class="text-lg font-semibold text-gray-800 dark:text-white">Categorías</h2>
        <div class="mt-3 flex gap-2 overflow-x-auto pb-2">
            <button type="button" @click="elegirTipo(null)"
                :class="tipo === null ? 'bg-[#022c22] text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200'"
                class="shrink-0 rounded-full px-4 py-2 text-sm font-medium">
                Todos
            </button>
            <template x-for="t in tipos" :key="t.id_tipo_comercio">
                <button type="button" @click="elegirTipo(t.id_tipo_comercio)"
                    :class="tipo === t.id_tipo_comercio ? 'bg-[#022c22] text-white' : 'bg-gray-100 text-gray-700 dark:bg-gray-800 dark:text-gray-200'"
                    class="shrink-0 rounded-full px-4 py-2 text-sm font-medium"
                    x-text="t.nombre"></button>
            </template>
        </div>

        <h2 class="mt-8 text-lg font-semibold text-gray-800 dark:text-white">
            <span x-text="buscar ? 'Resultados para “' + buscar + '”' : 'Comercios'"></span>
        </h2>

        <p x-show="cargando" class="mt-4 text-sm text-gray-500">Cargando comercios...</p>
        <p x-show="!cargando && error" x-cloak class="mt-4 text-sm text-red-600" x-text="error"></p>
        <p x-show="!cargando && !error && comercios.length === 0" x-cloak class="mt-4 text-sm text-gray-500">
            No encontramos comercios.
        </p>

        <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            <template x-for="c in comercios" :key="c.id_comercio">
                <a :href="'/cliente/comercio/' + c.id_comercio"
                    class="block overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-sm transition hover:shadow-md dark:border-gray-800 dark:bg-gray-800">
                    <div class="flex h-32 items-center justify-center bg-gray-100 dark:bg-gray-700">
                        <template x-if="c.logo">
                            <img :src="c.logo" :alt="c.nombre" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!c.logo">
                            <span class="text-3xl font-bold text-gray-400" x-text="c.nombre.charAt(0)"></span>
                        </template>
                    </div>
                    <div class="p-4">
                        <div class="flex items-start justify-between gap-2">
                            <h3 class="font-semibold text-gray-800 dark:text-white" x-text="c.nombre"></h3>
                            <span class="shrink-0 text-sm text-amber-500" x-show="c.calificacion"
                                x-text="'★ ' + Number(c.calificacion).toFixed(1)"></span>
                        </div>
                        <p class="text-xs text-gray-500" x-text="c.tipo ? c.tipo.nombre : ''"></p>
                        <p class="mt-2 line-clamp-2 text-sm text-gray-600 dark:text-gray-300" x-text="c.descripcion"></p>
                        <p class="mt-3 text-xs text-gray-500">
                            <span x-text="c.tiempo_promedio_min + ' min'"></span> ·
                            Envío desde L <span x-text="Number(c.costo_delivery_base).toFixed(2)"></span>
                        </p>
                    </div>
                </a>
            </template>
        </div>

        <div class="mt-6 flex justify-center" x-show="hayMas" x-cloak>
            <button type="button" @click="cargar(true)"
                class="rounded-full bg-[#022c22] px-6 py-2 text-sm font-medium text-white">
                Ver más
            </button>
        </div>

        <h2 class="mt-10 text-lg font-semibold text-gray-800 dark:text-white">Ofertas</h2>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('inicioComercios', () => ({
            tipos: [],
            comercios: [],
            tipo: null,
            buscar: new URLSearchParams(location.search).get('buscar') || '',
            pagina: 1,
            hayMas: false,
            cargando: false,
            error: '',

            async cargar(masPaginas = false) {
                if (!masPaginas) {
                    this.pagina = 1;
                    if (!this.tipos.length) this.cargarTipos();
                } else {
                    this.pagina++;
                }

                this.cargando = true;
                this.error = '';
                const params = new URLSearchParams({ page: this.pagina });
                if (this.tipo) params.set('tipo', this.tipo);
                if (this.buscar) params.set('buscar', this.buscar);

                try {
                    const r = await fetch('/api/comercios?' + params, { headers: { Accept: 'application/json' } });
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    const json = await r.json();
                    const datos = Array.isArray(json.data) ? json.data : [];
                    this.comercios = masPaginas ? this.comercios.concat(datos) : datos;
                    this.hayMas = json.current_page < json.last_page;
                } catch (e) {
                    console.error(e);
                    this.error = 'No pudimos cargar los comercios. Intenta de nuevo.';
                    if (masPaginas) {
                        this.pagina--;
                    } else {
                        this.comercios = [];
                        this.hayMas = false;
                    }
                } finally {
                    this.cargando = false;
                }
            },

            async cargarTipos() {
                try {
                    const r = await fetch('/api/tipos-comercio', { headers: { Accept: 'application/json' } });
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    const json = await r.json();
                    const tipos = json.data ?? json;
                    this.tipos = Array.isArray(tipos) ? tipos : [];
                } catch (e) {
                    console.error(e);
                }
            },

            elegirTipo(id) {
                this.tipo = id;
                this.cargar();
            },
        }));
    });
</script>
@endpush