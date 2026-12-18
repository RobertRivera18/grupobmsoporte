<div class="px-6 py-12 text-center text-gray-400">
    <i class="fas fa-id-card mb-2 text-3xl"></i>
    @if ($hayFiltros)
        <p class="text-sm">No hay credenciales con esos filtros.</p>
        <button type="button" wire:click="limpiarFiltros" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">Limpiar filtros</button>
    @else
        <p class="text-sm">Aún no hay credenciales registradas.</p>
        <button type="button" wire:click="abrirNuevo" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">Registrar la primera</button>
    @endif
</div>
