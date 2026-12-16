{{-- Resumen y botón de envío de los formularios de movimientos. --}}
<div class="flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
    <p class="text-sm text-gray-500">
        <span class="font-semibold tabular-nums text-gray-800" x-text="lineasValidas.length"></span> prenda(s) ·
        <span class="font-semibold tabular-nums text-gray-800" x-text="totalUnidades"></span> unidad(es)
        <span x-show="hayExcesos" x-cloak class="ml-2 font-medium text-rose-600"><i class="fas fa-triangle-exclamation"></i> Hay líneas sin stock suficiente.</span>
    </p>
    <button type="submit" :disabled="enviando || hayExcesos || lineasValidas.length === 0"
        class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
        <i class="fas" :class="enviando ? 'fa-circle-notch fa-spin' : '{{ $icono }}'"></i>
        <span x-text="enviando ? 'Guardando…' : @js($texto)"></span>
    </button>
</div>
