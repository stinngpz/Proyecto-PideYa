<header
    class="sticky top-0 z-60 flex w-full shrink-0 bg-[#022c22] xl:h-16 dark:bg-gray-950"
    x-data="{
        isApplicationMenuOpen: false,
        toggleApplicationMenu() {
            this.isApplicationMenuOpen = !this.isApplicationMenuOpen;
        }
    }">
    <div class="flex grow flex-col items-center justify-between xl:flex-row xl:px-6">
        <!-- Lado izquierdo -->
        <div
            class="flex w-full items-center justify-between gap-2 border-b border-white/10 px-3 py-2 sm:gap-4 xl:justify-normal xl:border-b-0 xl:px-0 xl:py-2 dark:border-gray-800">

            <!-- Logo -->
            <a href="/cliente" class="shrink-0"><img src="{{ asset('img/logo-pideya.png') }}" alt="PideYa" class="h-14 w-auto"></a>

            <!-- Botón de más opciones (celular) -->
            <x-ui.button variant="ghost" size="icon" aria-label="Abrir menú"
                class="text-white xl:hidden dark:text-gray-400" @click="toggleApplicationMenu()">
                <x-svg.horizontal-dots />
            </x-ui.button>
        </div>

        <!-- Lado derecho -->
        <div :class="isApplicationMenuOpen ? 'flex' : 'hidden'"
            class="w-full items-center justify-between gap-4 px-5 py-4 shadow-theme-md xl:flex xl:justify-end xl:px-0 xl:shadow-none">
            <div class="2xsm:gap-3 flex items-center gap-2">
                <!-- Modo claro / oscuro -->
                <x-ui.button variant="outline" size="icon-lg" class="relative border-transparent bg-white/10 text-white shadow-none hover:bg-white/20 hover:text-white" aria-label="Cambiar tema" @click="$store.theme.toggle()">
                    <x-svg.sun x-show="$store.theme.resolvedTheme === 'dark'" />
                    <x-svg.moon x-show="$store.theme.resolvedTheme !== 'dark'" />
                </x-ui.button>


                <!-- Carrito: invitados y clientes pueden armarlo; la cuenta se pide al pagar -->
                @if (auth()->guest() || auth()->user()->rol === 'cliente')
                    <a href="{{ route('carrito.pagina') }}"
                        class="relative inline-flex size-11 items-center justify-center rounded-xl border border-transparent bg-white/10 text-white transition hover:bg-white/20"
                        aria-label="Ir al carrito" title="Carrito">
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12.2a1 1 0 0 0 1 .8h9.7a1 1 0 0 0 1-.8L21 7H6" />
                            <circle cx="9" cy="20" r="1.3" />
                            <circle cx="18" cy="20" r="1.3" />
                        </svg>
                        <span data-react="CarritoBadge" data-props="{{ json_encode(['url' => route('carrito.show')]) }}"></span>
                    </a>
                @endif

            </div>
            @auth
                <x-header.user-dropdown />
            @endauth

            @guest
                <a href="{{ route('login') }}" class="text-sm font-semibold text-white">Iniciar sesión</a>
                <a href="{{ route('login') }}" class="rounded-lg bg-[#459361] px-4 py-2 text-sm font-semibold text-white">Registrarse</a>
            @endguest
        </div>
    </div>
</header>