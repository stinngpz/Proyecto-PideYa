@extends('layouts.cliente')

@section('titulo', 'PideYa - Comercio')

@section('contenido')
    <div x-data="menuComercio({{ (int) $id }})" x-init="cargar()" @keydown.escape.window="cerrar()">

        <a href="/cliente" class="inline-flex items-center gap-1 text-sm text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white">
            <span>‹</span> Volver a comercios
        </a>

        <p x-show="cargando" class="mt-6 text-sm text-gray-500">Cargando menú...</p>

        <div x-show="!cargando && error" x-cloak class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 text-center dark:border-red-900 dark:bg-red-950/40">
            <p class="text-sm text-red-700 dark:text-red-300" x-text="error"></p>
            <a href="/cliente" class="mt-3 inline-block rounded-full bg-[#022c22] px-5 py-2 text-sm font-medium text-white">Ver otros comercios</a>
        </div>

        <template x-if="!cargando && comercio">
            <div class="mt-4">
                <div class="relative overflow-hidden rounded-2xl bg-[#022c22]">
                    <template x-if="comercio.banner">
                        <img :src="comercio.banner" :alt="comercio.nombre" class="h-40 w-full object-cover sm:h-56">
                    </template>
                    <template x-if="!comercio.banner">
                        <div class="h-40 w-full bg-gradient-to-r from-[#022c22] to-[#459361] sm:h-56"></div>
                    </template>
                </div>

                <div class="-mt-10 flex flex-col gap-4 px-2 sm:flex-row sm:items-end sm:px-6">
                    <div class="relative flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl border-4 border-white bg-gray-100 shadow dark:border-gray-900 dark:bg-gray-700">
                        <template x-if="comercio.logo">
                            <img :src="comercio.logo" :alt="comercio.nombre" class="h-full w-full object-cover">
                        </template>
                        <template x-if="!comercio.logo">
                            <span class="text-3xl font-bold text-gray-400" x-text="comercio.nombre.charAt(0)"></span>
                        </template>
                    </div>

                    <div class="flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-bold text-gray-800 dark:text-white" x-text="comercio.nombre"></h1>
                            <span class="rounded-full px-3 py-0.5 text-xs font-semibold"
                                :class="comercio.abierto ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-700'"
                                x-text="comercio.abierto ? 'Abierto' : 'Cerrado'"></span>
                        </div>
                        <p class="text-sm text-gray-500" x-text="comercio.tipo ? comercio.tipo.nombre : ''"></p>
                    </div>
                </div>

                <div class="mt-4 px-2 sm:px-6">
                    <p class="text-sm text-gray-600 dark:text-gray-300" x-text="comercio.descripcion"></p>

                    <div class="mt-3 flex flex-wrap gap-x-5 gap-y-1 text-sm text-gray-600 dark:text-gray-300">
                        <span x-show="comercio.calificacion > 0" class="text-amber-500" x-text="'★ ' + Number(comercio.calificacion).toFixed(1)"></span>
                        <span x-text="comercio.tiempo_promedio_min + ' min'"></span>
                        <span x-text="'Envío desde ' + dinero(comercio.costo_delivery_base)"></span>
                        <button type="button" class="font-medium text-[#459361] hover:underline" @click="verHorarios = !verHorarios"
                            x-text="verHorarios ? 'Ocultar horarios' : 'Ver horarios y sucursales'"></button>
                    </div>

                    <div x-show="verHorarios" x-cloak class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <template x-for="s in comercio.sucursales" :key="s.id_sucursal">
                            <div class="rounded-xl border border-gray-200 p-4 dark:border-gray-800">
                                <div class="flex items-center justify-between gap-2">
                                    <h3 class="font-semibold text-gray-800 dark:text-white" x-text="s.nombre"></h3>
                                    <span class="text-xs font-semibold" :class="s.abierta ? 'text-green-700' : 'text-red-600'"
                                        x-text="s.abierta ? 'Abierta' : 'Cerrada'"></span>
                                </div>
                                <p class="mt-1 text-xs text-gray-500" x-text="s.direccion"></p>
                                <ul class="mt-3 space-y-1 text-xs text-gray-600 dark:text-gray-300">
                                    <template x-for="h in horariosOrdenados(s.horarios)" :key="h.dia">
                                        <li class="flex justify-between">
                                            <span x-text="nombreDia(h.dia)"></span>
                                            <span x-text="h.apertura + ' - ' + h.cierre"></span>
                                        </li>
                                    </template>
                                    <li x-show="!s.horarios.length" class="text-gray-400">Sin horarios registrados</li>
                                </ul>
                            </div>
                        </template>
                        <p x-show="!comercio.sucursales.length" class="text-sm text-gray-500">Este comercio no tiene sucursales activas.</p>
                    </div>

                    <div x-show="!comercio.abierto" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-800 dark:bg-amber-950/40 dark:text-amber-300">
                        Este comercio está cerrado en este momento. Puedes ver el menú, pero no hacer pedidos.
                    </div>
                </div>

                <div class="sticky top-16 z-40 mt-6 border-b border-gray-200 bg-white py-3 dark:border-gray-800 dark:bg-gray-900">
                    <input type="search" x-model="texto" maxlength="100" placeholder="Buscar en el menú..."
                        class="h-10 w-full rounded-full border border-gray-300 bg-white px-4 text-sm text-gray-800 outline-hidden focus:border-[#459361] dark:border-gray-700 dark:bg-gray-800 dark:text-white">
                    <div class="mt-3 flex gap-2 overflow-x-auto pb-1" x-show="!texto">
                        <template x-for="c in comercio.categorias" :key="c.id_categoria">
                            <button type="button" @click="irA(c.id_categoria)"
                                class="shrink-0 rounded-full bg-gray-100 px-4 py-1.5 text-sm font-medium text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200"
                                x-text="c.nombre"></button>
                        </template>
                    </div>
                </div>

                <p x-show="!comercio.categorias.length" class="mt-6 text-sm text-gray-500">Este comercio todavía no tiene productos disponibles.</p>
                <p x-show="comercio.categorias.length && !categoriasFiltradas().length" class="mt-6 text-sm text-gray-500">
                    No encontramos productos con ese nombre.
                </p>

                <template x-for="c in categoriasFiltradas()" :key="c.id_categoria">
                    <section :id="'categoria-' + c.id_categoria" class="mt-8 scroll-mt-44">
                        <h2 class="text-lg font-semibold text-gray-800 dark:text-white" x-text="c.nombre"></h2>
                        <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                            <template x-for="p in c.productos" :key="p.id_comercio_producto">
                                <button type="button" @click="abrir(p)"
                                    class="flex gap-4 rounded-2xl border border-gray-200 bg-white p-3 text-left transition hover:shadow-md dark:border-gray-800 dark:bg-gray-800">
                                    <div class="flex-1">
                                        <h3 class="font-semibold text-gray-800 dark:text-white" x-text="p.nombre"></h3>
                                        <p class="mt-1 line-clamp-2 text-sm text-gray-500 dark:text-gray-400" x-text="p.descripcion || ''"></p>
                                        <p class="mt-2 font-semibold text-[#459361]" x-text="dinero(p.precio)"></p>
                                    </div>
                                    <div class="flex size-24 shrink-0 items-center justify-center overflow-hidden rounded-xl bg-gray-100 dark:bg-gray-700">
                                        <template x-if="p.foto">
                                            <img :src="p.foto" :alt="p.nombre" class="h-full w-full object-cover">
                                        </template>
                                        <template x-if="!p.foto">
                                            <span class="text-2xl font-bold text-gray-400" x-text="p.nombre.charAt(0)"></span>
                                        </template>
                                    </div>
                                </button>
                            </template>
                        </div>
                    </section>
                </template>
            </div>
        </template>

        <div x-show="producto" x-cloak class="fixed inset-0 z-[70] flex items-end justify-center bg-black/50 sm:items-center sm:p-4" @click.self="cerrar()">
            <template x-if="producto">
                <div class="flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-t-2xl bg-white sm:rounded-2xl dark:bg-gray-900">
                    <div class="overflow-y-auto">
                        <template x-if="producto.foto">
                            <img :src="producto.foto" :alt="producto.nombre" class="h-52 w-full object-cover">
                        </template>

                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h2 class="text-xl font-bold text-gray-800 dark:text-white" x-text="producto.nombre"></h2>
                                <button type="button" @click="cerrar()" aria-label="Cerrar" class="text-2xl leading-none text-gray-400 hover:text-gray-700">&times;</button>
                            </div>
                            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400" x-text="producto.descripcion || ''"></p>
                            <p class="mt-2 font-semibold text-[#459361]" x-text="dinero(producto.precio)"></p>

                            <template x-for="g in producto.grupos" :key="g.id_grupo">
                                <div class="mt-5">
                                    <div class="flex items-center justify-between gap-2 rounded-lg bg-gray-100 px-3 py-2 dark:bg-gray-800">
                                        <div>
                                            <p class="font-semibold text-gray-800 dark:text-white" x-text="g.nombre"></p>
                                            <p class="text-xs text-gray-500" x-text="reglaGrupo(g)"></p>
                                        </div>
                                        <span x-show="g.obligatorio" class="rounded-full px-2 py-0.5 text-xs font-semibold"
                                            :class="seleccion[g.id_grupo].length ? 'bg-green-100 text-green-800' : 'bg-gray-800 text-white dark:bg-gray-600'"
                                            x-text="seleccion[g.id_grupo].length ? 'Listo' : 'Obligatorio'"></span>
                                    </div>

                                    <template x-for="o in g.opciones" :key="o.id_opcion">
                                        <label class="flex cursor-pointer items-center justify-between gap-3 border-b border-gray-100 px-3 py-3 dark:border-gray-800">
                                            <span class="flex items-center gap-3">
                                                <input :type="g.tipo === 'unica' ? 'radio' : 'checkbox'" :name="'grupo-' + g.id_grupo"
                                                    :checked="elegida(g, o)" @click="alternar(g, o)"
                                                    :disabled="!elegida(g, o) && llegoAlMaximo(g)"
                                                    class="size-4 accent-[#459361]">
                                                <span class="text-sm text-gray-700 dark:text-gray-200" x-text="o.nombre"></span>
                                            </span>
                                            <span class="text-sm text-gray-500" x-show="o.precio_adicional > 0" x-text="'+ ' + dinero(o.precio_adicional)"></span>
                                        </label>
                                    </template>
                                    <p x-show="!g.opciones.length" class="px-3 py-3 text-sm text-gray-400">No hay opciones disponibles.</p>
                                </div>
                            </template>

                            <div class="mt-5">
                                <label class="text-sm font-semibold text-gray-800 dark:text-white" for="notas-producto">Notas para el comercio</label>
                                <textarea id="notas-producto" x-model="notas" maxlength="255" rows="2" placeholder="Ej.: sin cebolla"
                                    class="mt-2 w-full rounded-lg border border-gray-300 bg-white p-3 text-sm text-gray-800 outline-hidden focus:border-[#459361] dark:border-gray-700 dark:bg-gray-800 dark:text-white"></textarea>
                            </div>

                            <p x-show="aviso" x-cloak class="mt-3 text-sm text-red-600" x-text="aviso"></p>
                        </div>
                    </div>

                    <div class="flex items-center gap-3 border-t border-gray-200 p-4 dark:border-gray-800">
                        <div class="flex items-center rounded-full border border-gray-300 dark:border-gray-700">
                            <button type="button" @click="cantidad = Math.max(1, cantidad - 1)" class="px-3 py-2 text-lg text-gray-700 dark:text-gray-200" aria-label="Quitar uno">−</button>
                            <span class="w-8 text-center font-semibold text-gray-800 dark:text-white" x-text="cantidad"></span>
                            <button type="button" @click="cantidad = Math.min(50, cantidad + 1)" class="px-3 py-2 text-lg text-gray-700 dark:text-gray-200" aria-label="Agregar uno">+</button>
                        </div>
                        <button type="button" @click="agregar()" :disabled="enviando || !comercio.abierto"
                            class="flex flex-1 items-center justify-between rounded-full bg-[#022c22] px-5 py-3 text-sm font-semibold text-white disabled:cursor-not-allowed disabled:opacity-50">
                            <span x-text="comercio.abierto ? (enviando ? 'Agregando...' : 'Agregar') : 'Cerrado'"></span>
                            <span x-text="dinero(total())"></span>
                        </button>
                    </div>
                </div>
            </template>
        </div>

        <div x-show="mensaje" x-cloak x-transition
            class="fixed bottom-6 left-1/2 z-[80] -translate-x-1/2 rounded-full bg-[#022c22] px-5 py-3 text-sm font-medium text-white shadow-lg"
            x-text="mensaje"></div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('alpine:init', () => {
        Alpine.data('menuComercio', (id) => ({
            id,
            comercio: null,
            cargando: true,
            error: '',
            verHorarios: false,
            texto: '',
            producto: null,
            seleccion: {},
            cantidad: 1,
            notas: '',
            aviso: '',
            enviando: false,
            mensaje: '',
            dias: ['lunes', 'martes', 'miercoles', 'jueves', 'viernes', 'sabado', 'domingo'],
            nombresDias: { lunes: 'Lunes', martes: 'Martes', miercoles: 'Miércoles', jueves: 'Jueves', viernes: 'Viernes', sabado: 'Sábado', domingo: 'Domingo' },

            async cargar() {
                this.cargando = true;
                this.error = '';
                try {
                    const r = await fetch('/api/comercios/' + this.id, { headers: { Accept: 'application/json' } });
                    if (r.status === 404) throw new Error('Este comercio no está disponible.');
                    if (!r.ok) throw new Error('No pudimos cargar el menú. Intenta de nuevo.');
                    this.comercio = await r.json();
                    document.title = 'PideYa - ' + this.comercio.nombre;
                } catch (e) {
                    console.error(e);
                    this.error = e.message || 'No pudimos cargar el menú. Intenta de nuevo.';
                } finally {
                    this.cargando = false;
                }
            },

            dinero(n) {
                return 'L ' + Number(n || 0).toFixed(2);
            },

            nombreDia(dia) {
                return this.nombresDias[dia] ?? dia;
            },

            horariosOrdenados(horarios) {
                return [...horarios].sort((a, b) => this.dias.indexOf(a.dia) - this.dias.indexOf(b.dia));
            },

            categoriasFiltradas() {
                if (!this.comercio) return [];
                const t = this.texto.trim().toLowerCase();
                if (!t) return this.comercio.categorias;
                return this.comercio.categorias
                    .map((c) => ({
                        ...c,
                        productos: c.productos.filter((p) =>
                            p.nombre.toLowerCase().includes(t) || (p.descripcion || '').toLowerCase().includes(t)),
                    }))
                    .filter((c) => c.productos.length);
            },

            irA(idCategoria) {
                document.getElementById('categoria-' + idCategoria)?.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },

            abrir(p) {
                const seleccion = {};
                p.grupos.forEach((g) => {
                    seleccion[g.id_grupo] = g.tipo === 'unica' && g.obligatorio && g.opciones.length ? [g.opciones[0].id_opcion] : [];
                });
                this.seleccion = seleccion;
                this.cantidad = 1;
                this.notas = '';
                this.aviso = '';
                this.producto = p;
                document.body.style.overflow = 'hidden';
            },

            cerrar() {
                if (this.enviando) return;
                this.producto = null;
                document.body.style.overflow = '';
            },

            maximo(g) {
                if (g.tipo === 'unica') return 1;
                return g.max_opciones || g.opciones.length;
            },

            reglaGrupo(g) {
                if (g.tipo === 'unica') return 'Elige 1';
                return g.max_opciones ? 'Elige hasta ' + g.max_opciones : 'Elige las que quieras';
            },

            elegida(g, o) {
                return (this.seleccion[g.id_grupo] || []).includes(o.id_opcion);
            },

            llegoAlMaximo(g) {
                return g.tipo === 'multiple' && this.seleccion[g.id_grupo].length >= this.maximo(g);
            },

            alternar(g, o) {
                const actual = this.seleccion[g.id_grupo];
                this.aviso = '';

                if (g.tipo === 'unica') {
                    this.seleccion[g.id_grupo] = actual.includes(o.id_opcion) && !g.obligatorio ? [] : [o.id_opcion];
                    return;
                }

                if (actual.includes(o.id_opcion)) {
                    this.seleccion[g.id_grupo] = actual.filter((x) => x !== o.id_opcion);
                } else if (actual.length < this.maximo(g)) {
                    this.seleccion[g.id_grupo] = [...actual, o.id_opcion];
                }
            },

            opcionesElegidas() {
                return Object.values(this.seleccion).flat();
            },

            unitario() {
                if (!this.producto) return 0;
                const elegidas = this.opcionesElegidas();
                const extra = this.producto.grupos
                    .flatMap((g) => g.opciones)
                    .filter((o) => elegidas.includes(o.id_opcion))
                    .reduce((suma, o) => suma + o.precio_adicional, 0);
                return this.producto.precio + extra;
            },

            total() {
                return this.unitario() * this.cantidad;
            },

            avisar(texto) {
                this.mensaje = texto;
                clearTimeout(this._temporizador);
                this._temporizador = setTimeout(() => (this.mensaje = ''), 3000);
            },

            async agregar(reemplazar = false) {
                const faltante = this.producto.grupos.find((g) => g.obligatorio && !this.seleccion[g.id_grupo].length);
                if (faltante) {
                    this.aviso = 'Elige una opción en "' + faltante.nombre + '".';
                    return;
                }

                this.enviando = true;
                this.aviso = '';

                try {
                    const r = await fetch('/carrito/items', {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({
                            id_comercio_producto: this.producto.id_comercio_producto,
                            cantidad: this.cantidad,
                            notas: this.notas.trim() || null,
                            opciones: this.opcionesElegidas(),
                            reemplazar,
                        }),
                    });

                    if (r.status === 401) {
                        location.href = '/login';
                        return;
                    }

                    const json = await r.json().catch(() => ({}));

                    if (r.status === 409 && json.reemplazar) {
                        this.enviando = false;
                        if (confirm(json.message)) await this.agregar(true);
                        return;
                    }

                    if (r.status === 403) throw new Error('Solo las cuentas de cliente pueden hacer pedidos.');
                    if (r.status === 419) throw new Error('Tu sesión expiró. Recarga la página.');
                    if (!r.ok) {
                        const primerError = json.errors ? Object.values(json.errors)[0][0] : null;
                        throw new Error(primerError || json.message || 'No pudimos agregar el producto.');
                    }

                    window.dispatchEvent(new CustomEvent('carrito-actualizado', { detail: json.carrito }));
                    this.enviando = false;
                    this.cerrar();
                    this.avisar(json.mensaje || 'Agregado al carrito.');
                } catch (e) {
                    console.error(e);
                    this.aviso = e.message;
                } finally {
                    this.enviando = false;
                }
            },
        }));
    });
</script>
@endpush
