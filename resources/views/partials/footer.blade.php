{{-- Pie de página: solo en pantallas grandes, en el celular se oculta --}}
<footer class="hidden bg-[#022c22] text-white lg:block dark:bg-gray-950">
    <div class="mx-auto max-w-6xl px-6 pt-10 pb-6">
        <div class="grid grid-cols-4 gap-8">
            <div>
                <img src="{{ asset('img/logo-pideya.png') }}" alt="PideYa" class="h-14 w-auto">
                <p class="mt-3 text-sm text-white/70">Lo que se te antoja, en minutos.</p>
            </div>

            <div>
                <h3 class="font-semibold">PideYa</h3>
                <ul class="mt-3 space-y-2 text-sm text-white/70">
                    <li><a href="{{ route('cliente.inicio') }}" class="hover:text-white">Inicio</a></li>
                    @auth
                        @if (auth()->user()->rol === 'cliente')
                            <li><a href="{{ route('cliente.pedidos.index') }}" class="hover:text-white">Mis pedidos</a></li>
                            <li><a href="{{ route('direcciones.index') }}" class="hover:text-white">Mis direcciones</a></li>
                        @endif
                        <li><a href="{{ route('soporte') }}" class="hover:text-white">Soporte</a></li>
                    @else
                        <li><a href="{{ route('login') }}" class="hover:text-white">Iniciar sesión</a></li>
                    @endauth
                </ul>
            </div>

            <div>
                <h3 class="font-semibold">Únete a PideYa</h3>
                <ul class="mt-3 space-y-2 text-sm text-white/70">
                    @guest
                        <li><a href="{{ route('login') }}" class="hover:text-white">Registra tu negocio</a></li>
                        <li><a href="{{ route('login') }}" class="hover:text-white">Trabaja como repartidor</a></li>
                    @else
                        <li>Registra tu negocio</li>
                        <li>Trabaja como repartidor</li>
                    @endguest
                    <li class="text-xs">Crea tu cuenta y elige el tipo de cuenta.</li>
                </ul>
            </div>

            <div>
                <h3 class="font-semibold">Contacto</h3>
                <ul class="mt-3 space-y-2 text-sm text-white/70">
                    <li>soporte@pideya.com</li>
                    <li>2200-0000</li>
                    <li>Todos los días de 8:00 a.m. a 10:00 p.m.</li>
                </ul>
            </div>
        </div>

        <div class="mt-8 flex items-center justify-between border-t border-white/20 pt-4 text-xs text-white/70">
            <span>PideYa © {{ date('Y') }}</span>
            <span>ISC-305 Programación Web · UNAH</span>
        </div>
    </div>
</footer>
