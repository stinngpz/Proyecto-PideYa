<!DOCTYPE html>
<html lang="es" class="h-full bg-[#F0E7E2]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>PideYa - Acceso</title>
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    @vite(['resources/css/panel.css', 'resources/js/panel.js'])
</head>
<body class="flex min-h-full items-center justify-center p-4">
<div class="w-full max-w-md rounded-2xl bg-white p-6 shadow"
    x-data="{ tab: @js(old('rol') ? 'registro' : 'login'), rol: @js(old('rol', 'cliente')) }">

    <a href="/cliente" class="mb-4 block text-center text-3xl font-bold text-[#022c22]">PideYa</a>

    @if (session('info'))
        <div class="mb-4 rounded-lg bg-blue-50 p-3 text-sm text-blue-800">{{ session('info') }}</div>
    @endif

    @if (str_contains(session('url.intended', ''), '/checkout'))
        <div class="mb-4 rounded-lg bg-[#F0E7E2] p-3 text-sm text-[#022c22]">
            Inicia sesión o crea tu cuenta para terminar tu pedido. Tu carrito se guarda.
        </div>
    @endif

    <div class="mb-5 grid grid-cols-2 rounded-lg bg-gray-100 p-1 text-sm font-semibold">
        <button type="button" @click="tab = 'login'"
                :class="tab === 'login' ? 'bg-white shadow' : 'text-gray-500'"
                class="rounded-md py-2">Iniciar sesión</button>
        <button type="button" @click="tab = 'registro'"
                :class="tab === 'registro' ? 'bg-white shadow' : 'text-gray-500'"
                class="rounded-md py-2">Crear cuenta</button>
    </div>

    {{-- LOGIN --}}
    <form x-show="tab === 'login'" method="POST" action="{{ route('login.post') }}" class="space-y-4">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium">Correo</label>
            <input type="email" name="correo" value="{{ old('correo') }}" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
            @if (!old('rol'))
                @error('correo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @endif
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Contraseña</label>
            <input type="password" name="password" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="recordar"> Recordarme
        </label>
        <button class="w-full rounded-lg bg-[#459361] py-2 font-semibold text-white">Entrar</button>
    </form>

    {{-- REGISTRO --}}
    <form x-show="tab === 'registro'" x-cloak method="POST" action="{{ route('registro.post') }}" class="space-y-3">
        @csrf
        <div>
            <label class="mb-1 block text-sm font-medium">Tipo de cuenta</label>
            <select name="rol" x-model="rol" class="w-full rounded-lg border border-gray-300 px-3 py-2">
                <option value="cliente"    @selected(old('rol') === 'cliente')>Cliente</option>
                <option value="comercio"   @selected(old('rol') === 'comercio')>Comercio afiliado</option>
                <option value="repartidor" @selected(old('rol') === 'repartidor')>Repartidor</option>
            </select>
            @error('rol') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div x-show="rol === 'comercio'" x-cloak class="space-y-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Nombre del negocio</label>
                <input type="text" name="nombre_negocio" value="{{ old('nombre_negocio') }}" maxlength="120"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                @error('nombre_negocio') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            @include('comercio.partials.tipo-negocio', [
                'campo'     => 'w-full rounded-lg border border-gray-300 px-3 py-2',
                'seleccion' => [
                    'grupo'          => old('grupo', ''),
                    'tipo'           => old('id_tipo_comercio'),
                    'especialidades' => old('especialidades', []),
                ],
            ])
            <div>
                <label class="mb-1 block text-sm font-medium">RTN del negocio (14 dígitos)</label>
                <input type="text" name="rtn" value="{{ old('rtn') }}" maxlength="14" inputmode="numeric"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                @error('rtn') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>

            <div class="rounded-lg bg-[#F0E7E2] p-3 text-sm text-gray-700">
                <p class="font-semibold text-[#022c22]">Después de registrarte, desde tu panel:</p>
                <ol class="mt-1 list-decimal space-y-0.5 ps-5">
                    <li>Subes tu constancia de RTN e identidad.</li>
                    <li>Agregas logo, sucursal y horarios.</li>
                    <li>Cargas tu menú.</li>
                    <li>PideYa revisa tus datos y te aprueba para vender.</li>
                </ol>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3">
            <div>
                <label class="mb-1 block text-sm font-medium">Nombre</label>
                <input type="text" name="nombre" value="{{ old('nombre') }}" required
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                @error('nombre') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label class="mb-1 block text-sm font-medium">Apellido</label>
                <input type="text" name="apellido" value="{{ old('apellido') }}" required
                       class="w-full rounded-lg border border-gray-300 px-3 py-2">
                @error('apellido') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Correo</label>
            <input type="email" name="correo" value="{{ old('rol') ? old('correo') : '' }}" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
            @if (old('rol'))
                @error('correo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @endif
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Teléfono (8 dígitos)</label>
            <input type="text" name="telefono" value="{{ old('telefono') }}" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
            @error('telefono') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <label class="mb-1 block text-sm font-medium">Contraseña</label>
            <input type="password" name="password" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label class="mb-1 block text-sm font-medium">Confirmar contraseña</label>
            <input type="password" name="password_confirmation" required
                   class="w-full rounded-lg border border-gray-300 px-3 py-2">
        </div>

        <div x-show="rol === 'comercio'" x-cloak>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="terminos" value="1" class="mt-1" @checked(old('terminos'))>
                <span>Acepto los términos y condiciones para comercios afiliados, incluida la comisión de PideYa por cada venta.</span>
            </label>
            @error('terminos') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <button class="w-full rounded-lg bg-[#022c22] py-2 font-semibold text-white">Registrarme</button>
    </form>
</div>
</body>
</html>