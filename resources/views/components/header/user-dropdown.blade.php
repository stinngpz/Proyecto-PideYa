<x-ui.dropdown-menu>
    <x-ui.dropdown-menu.trigger class="dropdown-toggle flex items-center text-white dark:text-gray-400">

        <span class="me-1 block text-sm font-medium">Mi Perfil</span>

        <x-svg.chevron-down class="size-5 text-white duration-200 dark:text-gray-400"
            x-bind:class="open ? 'rotate-180' : 'rotate-0'" />
    </x-ui.dropdown-menu.trigger>

    <x-ui.dropdown-menu.content align="end" :side-offset="12" class="w-65 p-3">
        <div class="px-3 py-2">
            <span class="block text-sm font-medium text-gray-700 dark:text-gray-400">Mi cuenta</span>
            <span class="mt-0.5 block text-xs text-gray-500 dark:text-gray-400">{{ auth()->user()->correo }}</span>
        </div>

        <x-ui.dropdown-menu.separator />

        <x-ui.dropdown-menu.item :to="route('cuenta')">
            <x-svg.user-circle class="size-6" />
            {{ __('Mi cuenta') }}
        </x-ui.dropdown-menu.item>

        @if (auth()->user()->rol === 'cliente')
            <x-ui.dropdown-menu.item :to="route('cliente.pedidos.index')">
                <x-svg.list class="size-6" />
                {{ __('Mis pedidos') }}
            </x-ui.dropdown-menu.item>

            <x-ui.dropdown-menu.item :to="route('direcciones.index')">
                <x-svg.target class="size-6" />
                {{ __('Mis direcciones') }}
            </x-ui.dropdown-menu.item>
        @endif

        <x-ui.dropdown-menu.item :to="route('soporte')">
            <x-svg.info-circle class="size-6" />
            {{ __('Soporte') }}
        </x-ui.dropdown-menu.item>

        <x-ui.dropdown-menu.separator />

        <form id="logout-form" method="POST" action="{{ route('logout') }}" class="hidden">@csrf</form>
        <x-ui.dropdown-menu.item variant="destructive"
            x-on:click.capture="document.getElementById('logout-form').submit()">
            <x-svg.log-out />
            {{ __('Cerrar sesión') }}
        </x-ui.dropdown-menu.item>
    </x-ui.dropdown-menu.content>
</x-ui.dropdown-menu>