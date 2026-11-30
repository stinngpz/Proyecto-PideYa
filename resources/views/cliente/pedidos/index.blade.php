@extends('layouts.cliente')

@section('titulo', 'PideYa - Mis pedidos')

@use('App\Helpers\FlujoPedido')

@section('contenido')
<div class="mx-auto max-w-3xl space-y-4">
    <h1 class="text-xl font-semibold text-gray-800 dark:text-white">Mis pedidos</h1>

    @forelse ($pedidos as $pedido)
        @php $activo = !in_array($pedido->estado?->nombre, ['Entregado', 'Cancelado'], true); @endphp
        <a href="{{ route('cliente.pedidos.show', $pedido->id_pedido) }}"
           class="flex items-center justify-between gap-4 rounded-2xl border bg-white p-4 shadow-sm transition hover:shadow-md dark:bg-gray-800 {{ $activo ? 'border-[#459361]' : 'border-gray-200 dark:border-gray-700' }}">
            <div class="min-w-0">
                <p class="font-semibold text-gray-800 dark:text-white">{{ $pedido->comercio?->nombre }}</p>
                <p class="text-sm text-gray-500">
                    #{{ $pedido->id_pedido }} · {{ $pedido->fecha_creacion?->format('d/m/Y h:i a') }} · {{ $pedido->detalles_count }} {{ $pedido->detalles_count === 1 ? 'producto' : 'productos' }}
                </p>
            </div>
            <div class="shrink-0 text-right">
                <span class="rounded-full px-3 py-1 text-xs font-semibold {{ FlujoPedido::color($pedido->estado?->nombre) }}">{{ $pedido->estado?->nombre }}</span>
                <p class="mt-1 text-sm font-semibold text-gray-800 dark:text-white">L {{ number_format($pedido->total, 2) }}</p>
                @if ($activo)
                    <p class="text-xs font-semibold text-[#459361]">Seguir pedido →</p>
                @endif
            </div>
        </a>
    @empty
        <div class="rounded-2xl border border-dashed border-gray-300 p-10 text-center dark:border-gray-700">
            <p class="font-semibold text-gray-800 dark:text-white">Todavía no has hecho pedidos</p>
            <a href="/cliente" class="mt-3 inline-block rounded-lg bg-[#459361] px-4 py-2 text-sm font-semibold text-white">Ver comercios</a>
        </div>
    @endforelse

    {{ $pedidos->links() }}
</div>
@endsection
