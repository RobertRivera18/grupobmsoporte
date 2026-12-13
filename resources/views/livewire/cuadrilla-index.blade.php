@php
    $iniciales = fn($nombre) => collect(preg_split('/\s+/', trim($nombre)))->take(2)
        ->map(fn($p) => mb_substr($p, 0, 1))->implode('');
@endphp

<div class="space-y-5">

    {{-- Encabezado --}}
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Gestión de Cuadrillas</h1>
            <p class="text-sm text-gray-500">Administra los integrantes y el estado de las cuadrillas operativas.</p>
        </div>
        <a href="{{ route('admin.cuadrillas.create') }}"
            class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-4 py-2.5 rounded-lg shadow-sm transition">
            <i class="fas fa-plus text-xs"></i> Nueva cuadrilla
        </a>
    </div>

    {{-- Resumen (los KPI también filtran) --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ([
            ['Total', $resumen['total'], 'fa-people-group', 'bg-gray-100 text-gray-600', '', ''],
            ['Publicadas', $resumen['publicadas'], 'fa-circle-check', 'bg-emerald-50 text-emerald-600', 'estado', '1'],
            ['En revisión', $resumen['revision'], 'fa-hourglass-half', 'bg-amber-50 text-amber-600', 'estado', '0'],
            ['Sin integrantes', $resumen['sinIntegrantes'], 'fa-user-slash', 'bg-red-50 text-red-600', null, null],
        ] as [$label, $valor, $icono, $color, $campo, $filtro])
            @php $activo = $campo === 'estado' && $estado === $filtro; @endphp
            <button type="button"
                @if ($campo === 'estado') wire:click="$set('estado', '{{ $activo ? '' : $filtro }}')"
                @elseif ($campo === '') wire:click="limpiarFiltros" @endif
                @disabled($campo === null)
                @class([
                    'p-4 bg-white rounded-xl border shadow-sm flex items-center gap-3 text-left transition',
                    'border-red-300 ring-1 ring-red-300' => $activo,
                    'border-gray-100 hover:border-gray-200' => !$activo,
                    'cursor-default' => $campo === null,
                ])>
                <span class="w-10 h-10 rounded-lg flex items-center justify-center {{ $color }}">
                    <i class="fas {{ $icono }}"></i>
                </span>
                <span>
                    <span class="block text-xs font-medium text-gray-500">{{ $label }}</span>
                    <span class="block text-xl font-bold text-gray-900 tabular-nums">{{ $valor }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Filtros --}}
    <div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 items-center">
            <div class="relative sm:col-span-2 lg:col-span-1">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input wire:model.live.debounce.300ms="search" type="search" aria-label="Buscar"
                    class="w-full pl-9 pr-8 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-red-500 focus:ring-2 focus:ring-red-500/20 transition"
                    placeholder="Cuadrilla o integrante…">
                <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 pr-3 flex items-center text-red-500">
                    <i class="fas fa-circle-notch fa-spin text-xs"></i>
                </span>
            </div>

            <select wire:model.live="empresa" aria-label="Empresa"
                class="w-full text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-red-500 focus:ring-2 focus:ring-red-500/20">
                <option value="">Todas las empresas</option>
                @foreach (\App\Models\Cuadrilla::EMPRESAS as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>

            <select wire:model.live="estado" aria-label="Estado"
                class="w-full text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-red-500 focus:ring-2 focus:ring-red-500/20">
                <option value="">Todos los estados</option>
                @foreach (\App\Models\Cuadrilla::ESTADOS as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>

            @unless ($ciudadFija)
                <select wire:model.live="ciudad" aria-label="Ciudad"
                    class="w-full text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-red-500 focus:ring-2 focus:ring-red-500/20">
                    <option value="">Todas las ciudades</option>
                    @foreach (\App\Models\Cuadrilla::CIUDADES as $id => $nombre)
                        <option value="{{ $id }}">{{ $nombre }}</option>
                    @endforeach
                </select>
            @endunless
        </div>

        @if ($hayFiltros)
            <div class="mt-3 flex items-center justify-between text-xs">
                <span class="text-gray-500">{{ $cuadrillas->total() }} resultado(s)</span>
                <button wire:click="limpiarFiltros" class="inline-flex items-center gap-1 font-medium text-gray-500 hover:text-red-600 transition">
                    <i class="fas fa-xmark"></i> Limpiar filtros
                </button>
            </div>
        @endif
    </div>

    @if ($cuadrillas->isNotEmpty())
        <div class="bg-white shadow-sm border border-gray-100 rounded-xl overflow-hidden"
            wire:loading.class="opacity-60" wire:target="search, empresa, estado, ciudad, limpiarFiltros, gotoPage, nextPage, previousPage">

            {{-- Escritorio --}}
            <table class="hidden md:table min-w-full text-sm">
                <thead class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3 text-left">Cuadrilla</th>
                        <th class="px-5 py-3 text-left">Empresa</th>
                        <th class="px-5 py-3 text-left">Integrantes</th>
                        <th class="px-5 py-3 text-center">Equipos</th>
                        <th class="px-5 py-3 text-left">Estado</th>
                        @if ($esAdmin)
                            <th class="px-5 py-3 text-right">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach ($cuadrillas as $cuadrilla)
                        <tr wire:key="cuadrilla-{{ $cuadrilla->id }}" class="hover:bg-gray-50/60 transition-colors">
                            <td class="px-5 py-3.5">
                                @if ($esAdmin)
                                    <a href="{{ route('admin.cuadrillas.edit', $cuadrilla) }}" class="font-semibold text-gray-900 hover:text-red-600">{{ $cuadrilla->cua_nombre }}</a>
                                @else
                                    <span class="font-semibold text-gray-900">{{ $cuadrilla->cua_nombre }}</span>
                                @endif
                                <p class="text-xs text-gray-500 mt-0.5"><i class="fas fa-location-dot text-[10px] mr-0.5"></i>{{ $cuadrilla->ciudad_nombre }}</p>
                            </td>
                            <td class="px-5 py-3.5">@include('livewire.partials.cuadrilla-empresa')</td>
                            <td class="px-5 py-3.5">@include('livewire.partials.cuadrilla-integrantes')</td>
                            <td class="px-5 py-3.5 text-center">
                                <span @class([
                                    'inline-flex items-center gap-1 text-xs font-medium px-2 py-0.5 rounded-full',
                                    'bg-slate-100 text-slate-700' => $cuadrilla->equipos_activos_count,
                                    'text-gray-300' => !$cuadrilla->equipos_activos_count,
                                ])>
                                    <i class="fas fa-mobile-screen text-[10px]"></i>{{ $cuadrilla->equipos_activos_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5">@include('livewire.partials.cuadrilla-estado')</td>
                            @if ($esAdmin)
                                <td class="px-5 py-3.5">@include('livewire.partials.cuadrilla-acciones')</td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>

            {{-- Móvil --}}
            <ul class="md:hidden divide-y divide-gray-100">
                @foreach ($cuadrillas as $cuadrilla)
                    <li wire:key="cuadrilla-m-{{ $cuadrilla->id }}" class="p-4 space-y-3">
                        <div class="flex justify-between items-start gap-3">
                            <div class="min-w-0">
                                <p class="font-semibold text-gray-900 truncate">{{ $cuadrilla->cua_nombre }}</p>
                                <p class="text-xs text-gray-500"><i class="fas fa-location-dot text-[10px] mr-0.5"></i>{{ $cuadrilla->ciudad_nombre }}
                                    · {{ $cuadrilla->equipos_activos_count }} equipo(s)</p>
                            </div>
                            @include('livewire.partials.cuadrilla-empresa')
                        </div>
                        @include('livewire.partials.cuadrilla-integrantes')
                        <div class="flex items-center justify-between pt-2 border-t border-gray-50">
                            @include('livewire.partials.cuadrilla-estado')
                            @if ($esAdmin)
                                @include('livewire.partials.cuadrilla-acciones')
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>

        @if ($cuadrillas->hasPages())
            <div>{{ $cuadrillas->links() }}</div>
        @endif
    @else
        <div class="bg-white rounded-xl border border-gray-100 p-12 text-center shadow-sm">
            <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3">
                <i class="fas fa-people-group"></i>
            </div>
            <h3 class="text-sm font-semibold text-gray-900">No hay cuadrillas</h3>
            <p class="mt-1 text-sm text-gray-500">
                {{ $hayFiltros ? 'Ninguna cuadrilla coincide con los filtros seleccionados.' : 'Crea la primera cuadrilla para empezar.' }}
            </p>
            @if ($hayFiltros)
                <button wire:click="limpiarFiltros" class="mt-3 text-sm text-red-600 hover:underline">Limpiar filtros</button>
            @endif
        </div>
    @endif
</div>
