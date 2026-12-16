{{--
    Barra de filtros de los historiales (Livewire). Propiedades esperadas en el
    componente: search, ubicacion, desde, hasta y, si $conOrigen, origen.
    Parámetros: $placeholder, $conOrigen, $ubicaciones (id => nombre), $hayFiltros
--}}
@php
    $campo = 'w-full rounded-lg border border-gray-200 bg-gray-50 py-2 text-sm transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20';
    $conOrigen = $conOrigen ?? false;
    $conBodega = count($ubicaciones) > 1;
@endphp

<div class="grid grid-cols-2 gap-3 border-b border-gray-100 p-4 md:grid-cols-12">
    <div class="relative col-span-2 {{ $conBodega && $conOrigen ? 'md:col-span-4' : 'md:col-span-6' }}">
        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400"><i class="fas fa-search text-xs"></i></span>
        <input wire:model.live.debounce.400ms="search" type="search" aria-label="Buscar" placeholder="{{ $placeholder ?? 'Buscar…' }}"
            class="{{ $campo }} pl-9">
    </div>
    @if ($conBodega)
        <select wire:model.live="ubicacion" aria-label="Bodega" class="{{ $campo }} col-span-2 md:col-span-2">
            <option value="">Todas las bodegas</option>
            @foreach ($ubicaciones as $id => $nombre)
                <option value="{{ $id }}">{{ $nombre }}</option>
            @endforeach
        </select>
    @endif
    <input wire:model.live="desde" type="date" aria-label="Desde" title="Desde" class="{{ $campo }} md:col-span-2">
    <input wire:model.live="hasta" type="date" aria-label="Hasta" title="Hasta" class="{{ $campo }} md:col-span-2">
    @if ($conOrigen)
        <select wire:model.live="origen" aria-label="Origen" class="{{ $campo }} col-span-2 md:col-span-2">
            <option value="">Todas</option>
            <option value="normal">Registradas</option>
            <option value="historica">Históricas</option>
        </select>
    @endif
    @if ($hayFiltros)
        <button type="button" wire:click="limpiarFiltros" class="col-span-2 text-left text-xs font-medium text-gray-500 transition hover:text-rose-600 md:col-span-12">
            <i class="fas fa-filter-circle-xmark"></i> Limpiar filtros
        </button>
    @endif
</div>
