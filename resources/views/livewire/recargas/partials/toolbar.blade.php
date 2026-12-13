{{--
    Barra de búsqueda + filtro por ciudad.
    Variables: $conteo (array ciudad => total), $mostrarCiudades (bool)
--}}
@php
    $tabs = ['' => 'Todas'] + \App\Models\Cuadrilla::CIUDADES;
@endphp

<div class="flex flex-col lg:flex-row lg:items-center gap-3">
    <div class="relative flex-1 min-w-0">
        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
            <i class="fas fa-search text-xs"></i>
        </span>
        <input type="search" wire:model.live.debounce.300ms="search" aria-label="Buscar cuadrillas"
            placeholder="Buscar por cuadrilla, ciudad, línea o integrante…"
            class="w-full pl-9 pr-9 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
        <span wire:loading.delay wire:target="search"
            class="absolute inset-y-0 right-0 pr-3 flex items-center text-blue-500">
            <i class="fas fa-circle-notch fa-spin text-xs"></i>
        </span>
    </div>

    @if ($mostrarCiudades ?? true)
        <div class="inline-flex p-1 bg-gray-100 rounded-lg shrink-0" role="tablist" aria-label="Filtrar por ciudad">
            @foreach ($tabs as $id => $nombre)
                @php $activo = (string) $ciudad === (string) $id; @endphp
                <button type="button" role="tab" aria-selected="{{ $activo ? 'true' : 'false' }}"
                    wire:click="filtrarCiudad('{{ $id }}')"
                    @class([
                        'inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium rounded-md transition',
                        'bg-white text-gray-900 shadow-sm' => $activo,
                        'text-gray-500 hover:text-gray-800' => !$activo,
                    ])>
                    {{ $nombre }}
                    <span @class([
                        'px-1.5 py-0.5 rounded-full text-[10px] font-semibold',
                        'bg-blue-100 text-blue-700' => $activo,
                        'bg-gray-200 text-gray-600' => !$activo,
                    ])>{{ $conteo[$id] ?? 0 }}</span>
                </button>
            @endforeach
        </div>
    @endif

</div>
