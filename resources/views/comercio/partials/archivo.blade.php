{{-- Selector de imagen en español con vista previa.
     Recibe: $nombre, $etiqueta, $ayuda, $actual (URL de la imagen guardada o null), $forma ('cuadro' o 'banda') --}}
@php $forma = $forma ?? 'cuadro'; @endphp

<div x-data="{ vista: @js($actual), archivo: '' }">
    @if ($etiqueta)
        <p class="mb-1 text-sm font-medium dark:text-gray-300">{{ $etiqueta }}</p>
    @endif
    <div class="{{ $forma === 'banda' ? 'space-y-2' : 'flex items-center gap-4' }}">
        <div class="{{ $forma === 'banda' ? 'h-28 w-full' : 'size-20 shrink-0' }} flex items-center justify-center overflow-hidden rounded-xl border border-dashed border-gray-300 bg-gray-50 dark:border-gray-600 dark:bg-gray-900">
            <img x-show="vista" :src="vista" alt="" class="h-full w-full object-cover">
            <span x-show="!vista" class="px-2 text-center text-xs text-gray-400">Sin imagen</span>
        </div>
        <div class="min-w-0">
            <label class="inline-flex cursor-pointer items-center rounded-lg bg-[#F0E7E2] px-3 py-2 text-sm font-semibold text-[#022c22] hover:bg-[#e6d8d0]">
                <span x-text="vista ? 'Cambiar imagen' : 'Elegir imagen'"></span>
                <input type="file" name="{{ $nombre }}" accept=".jpg,.jpeg,.png,.webp" class="sr-only"
                       @change="const f = $event.target.files[0]; archivo = f ? f.name : ''; if (f) vista = URL.createObjectURL(f)">
            </label>
            <p class="mt-1 truncate text-xs text-gray-500" x-text="archivo || @js($ayuda)"></p>
        </div>
    </div>
</div>
