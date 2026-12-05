@extends('layouts.cliente')

@section('titulo', 'PideYa')

@section('portada')
    <section class="relative overflow-hidden bg-[#022c22] text-white dark:bg-gray-950">
        {{-- Luces de fondo --}}
        <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-[#459361]/40 blur-3xl" aria-hidden="true"></div>
        <div class="pointer-events-none absolute -bottom-32 left-1/3 size-80 rounded-full bg-[#76BB20]/20 blur-3xl" aria-hidden="true"></div>

        <div class="relative mx-auto max-w-(--breakpoint-2xl) px-4 pt-12 pb-32 md:px-6 md:pt-16 lg:grid lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center lg:gap-12">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-white/15 bg-white/5 px-3 py-1 text-xs font-semibold tracking-wide text-[#76BB20]">
                    <span class="size-2 rounded-full bg-[#76BB20]"></span>
                    DELIVERY MULTICOMERCIO
                </p>

                <h1 class="mt-4 text-4xl leading-tight font-bold sm:text-5xl lg:text-6xl">
                    Lo que se te antoja,<br>
                    <span class="text-[#76BB20]">en minutos.</span>
                </h1>

                <p class="mt-4 max-w-md text-gray-300">
                    Comida, súper, farmacia y más. Pide a tus comercios favoritos y sigue tu pedido hasta tu puerta.
                </p>

                <ul class="mt-6 flex flex-wrap gap-x-6 gap-y-2 text-sm text-gray-200">
                    @foreach (['Sigue a tu repartidor en el mapa', 'Envío calculado por distancia', 'Factura en cada pedido'] as $beneficio)
                        <li class="flex items-center gap-2">
                            <svg class="size-4 text-[#76BB20]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m5 13 4 4L19 7" />
                            </svg>
                            {{ $beneficio }}
                        </li>
                    @endforeach
                </ul>
            </div>

            {{-- Tipos de comercio (solo en pantallas grandes) --}}
            <div class="hidden grid-cols-2 gap-3 lg:grid" aria-hidden="true">
                @foreach ([
                    ['Restaurantes', 'M4 11h16M5 11a7 7 0 0 1 14 0M4 15h16l-1 4H5l-1-4Z'],
                    ['Supermercados', 'M3 4h2l2.4 10.2a1 1 0 0 0 1 .8h8.7a1 1 0 0 0 1-.8L20 7H6.2M9 20h.01M17 20h.01'],
                    ['Farmacias', 'M12 6v12M6 12h12M5 3h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2Z'],
                    ['Bebidas', 'M7 3h10l-1 18H8L7 3Zm0 5h10'],
                ] as $i => [$nombre, $icono])
                    <div class="w-40 rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur {{ $i % 2 ? 'translate-y-6' : '' }}">
                        <span class="flex size-10 items-center justify-center rounded-xl bg-[#76BB20]/15 text-[#76BB20]">
                            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icono }}" />
                            </svg>
                        </span>
                        <p class="mt-3 text-sm font-semibold">{{ $nombre }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@section('contenido')
    <div data-react="Marketplace">
        <p class="py-10 text-center text-sm text-gray-500 dark:text-gray-400">Cargando comercios...</p>
    </div>
@endsection
