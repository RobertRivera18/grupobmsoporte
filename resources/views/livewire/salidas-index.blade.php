@php
    use App\Models\SalidaEquipo;
@endphp

<div class="space-y-5">

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">{{ $esRevisor ? 'Solicitudes de salida de equipos' : 'Mis solicitudes de salida' }}</h1>
            <p class="text-sm text-gray-500">
                {{ $esRevisor ? 'Revisa, aprueba y controla la salida y devolución de equipos.' : 'Consulta el estado de tus solicitudes de salida de equipos.' }}
            </p>
        </div>
        <a href="{{ route('admin.salidas.create') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
            <i class="fas fa-plus text-xs"></i> Nueva solicitud
        </a>
    </div>

    {{-- Filtros por estado --}}
    <div class="flex gap-2 overflow-x-auto pb-1 -mx-1 px-1">
        @foreach (['' => ['Todas', 'fa-layer-group', 'bg-indigo-50 text-indigo-700 ring-indigo-200']] + SalidaEquipo::ESTADOS as $clave => [$label, $icono, $color])
            @php
                $activo = $estado === $clave;
                $n = $conteos[$clave] ?? 0;
            @endphp
            <button type="button" wire:click="$set('estado', '{{ $clave }}')" aria-pressed="{{ $activo ? 'true' : 'false' }}"
                @class([
                    'shrink-0 inline-flex items-center gap-2 pl-3 pr-2 py-1.5 rounded-lg text-sm font-medium border transition',
                    'bg-white border-indigo-300 ring-1 ring-indigo-300 text-gray-900 shadow-sm' => $activo,
                    'bg-white border-gray-200 text-gray-600 hover:border-gray-300' => !$activo,
                ])>
                <i class="fas {{ $icono }} text-xs {{ $activo ? 'text-indigo-600' : 'text-gray-400' }}"></i>
                {{ $label }}
                <span class="min-w-[1.5rem] text-center text-xs tabular-nums px-1.5 py-0.5 rounded-md ring-1 ring-inset {{ $n ? $color : 'bg-gray-50 text-gray-400 ring-gray-200' }}">{{ $n }}</span>
            </button>
        @endforeach
    </div>

    {{-- Búsqueda --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
            <input wire:model.live.debounce.400ms="search" type="search" aria-label="Buscar"
                class="w-full pl-9 pr-8 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"
                placeholder="{{ $esRevisor ? 'Buscar por equipo, serie o solicitante…' : 'Buscar por equipo o serie…' }}">
            <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 pr-3 flex items-center text-indigo-500">
                <i class="fas fa-circle-notch fa-spin text-xs"></i>
            </span>
        </div>
        @if ($hayFiltros)
            <button type="button" wire:click="limpiarFiltros"
                class="inline-flex items-center justify-center gap-1 px-3 text-xs font-medium text-gray-500 hover:text-red-600 transition">
                <i class="fas fa-xmark"></i> Limpiar filtros
            </button>
        @endif
    </div>

    {{-- Listado --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="hidden lg:grid grid-cols-12 gap-4 px-5 py-3 bg-gray-50 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wide">
            <span class="col-span-4">Equipo</span>
            <span class="col-span-2">{{ $esRevisor ? 'Solicitante' : 'Solicitada' }}</span>
            <span class="col-span-3">Periodo</span>
            <span class="col-span-2">Estado</span>
            <span class="col-span-1"></span>
        </div>

        <ul class="divide-y divide-gray-100 transition-opacity"
            wire:loading.class.delay="opacity-60" wire:target="search, estado, limpiarFiltros, gotoPage, nextPage, previousPage">
            @forelse ($salidas as $salida)
                @php [$label, $icono, $color] = SalidaEquipo::ESTADOS[$salida->estado] ?? [ucfirst($salida->estado), 'fa-circle', 'bg-gray-100 text-gray-600 ring-gray-200']; @endphp
                <li wire:key="salida-{{ $salida->id }}">
                    <a href="{{ route('admin.salidas.edit', $salida) }}"
                        class="grid grid-cols-1 lg:grid-cols-12 gap-2 lg:gap-4 items-center px-4 lg:px-5 py-4 hover:bg-gray-50/80 transition group">

                        {{-- Equipo --}}
                        <div class="lg:col-span-4 flex items-center gap-3 min-w-0">
                            <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center shrink-0"><i class="fas fa-laptop text-sm"></i></span>
                            <span class="min-w-0">
                                <span class="block text-sm font-medium text-gray-900 truncate">{{ $salida->equipo->nombre ?? 'Equipo eliminado' }}</span>
                                <span class="block text-xs text-gray-500 truncate">
                                    {{ collect([$salida->equipo?->marca, $salida->equipo?->modelo])->filter()->join(' · ') }}
                                    @if ($salida->equipo?->serie)<span class="font-mono"> · {{ $salida->equipo->serie }}</span>@endif
                                </span>
                            </span>
                        </div>

                        {{-- Solicitante / fecha de solicitud --}}
                        <div class="lg:col-span-2 min-w-0 text-xs">
                            @if ($esRevisor)
                                <span class="block text-sm text-gray-800 truncate">{{ $salida->user->name ?? '—' }}</span>
                            @endif
                            <span class="block text-gray-500" title="{{ $salida->created_at?->format('d/m/Y H:i') }}">
                                <span class="lg:hidden">Solicitada </span>{{ $salida->created_at?->diffForHumans() }}
                            </span>
                        </div>

                        {{-- Periodo --}}
                        <div class="lg:col-span-3 text-xs text-gray-600">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="far fa-calendar text-gray-400"></i>
                                {{ $salida->fecha_salida_solicitada?->format('d/m/Y') ?? '—' }}
                                <i class="fas fa-arrow-right text-[9px] text-gray-300"></i>
                                {{ $salida->fecha_retorno_estimada?->format('d/m/Y') ?? 'Sin definir' }}
                            </span>
                            @if ($salida->vencida)
                                <span class="block mt-0.5 text-[11px] font-medium text-red-600"><i class="fas fa-triangle-exclamation"></i> Retorno vencido</span>
                            @endif
                        </div>

                        {{-- Estado --}}
                        <div class="lg:col-span-2">
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-md ring-1 ring-inset {{ $color }}">
                                <i class="fas {{ $icono }}"></i> {{ $label }}
                            </span>
                            @if ($salida->aprobador && $esRevisor)
                                <span class="block mt-0.5 text-[11px] text-gray-400 truncate">por {{ $salida->aprobador->name }}</span>
                            @endif
                        </div>

                        <div class="hidden lg:flex lg:col-span-1 justify-end text-gray-300 group-hover:text-indigo-500 transition">
                            <i class="fas fa-chevron-right text-xs"></i>
                        </div>
                    </a>
                </li>
            @empty
                <li class="p-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3"><i class="fas fa-right-from-bracket"></i></div>
                    @if ($hayFiltros)
                        <p class="text-sm font-semibold text-gray-900">Sin resultados</p>
                        <button type="button" wire:click="limpiarFiltros" class="mt-2 text-sm text-indigo-600 hover:underline">Limpiar filtros</button>
                    @else
                        <p class="text-sm font-semibold text-gray-900">Aún no hay solicitudes</p>
                        <a href="{{ route('admin.salidas.create') }}" class="mt-2 inline-block text-sm text-indigo-600 hover:underline">Crear la primera solicitud</a>
                    @endif
                </li>
            @endforelse
        </ul>
    </div>

    @if ($salidas->hasPages())
        <div>{{ $salidas->links() }}</div>
    @endif
</div>
