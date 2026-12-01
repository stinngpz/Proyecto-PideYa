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
    <div data-react="Marketplace">
        <p class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">Cargando comercios...</p>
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