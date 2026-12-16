@php
    use App\Models\SolicitudDesvinculacion as SD;

    $tarjetas = [
        '' => ['Solicitudes', 'fa-folder-open', 'text-indigo-600 bg-indigo-50'],
        'en_proceso' => ['En proceso', 'fa-hourglass-half', 'text-amber-600 bg-amber-50'],
        'completadas' => ['Completadas', 'fa-circle-check', 'text-emerald-600 bg-emerald-50'],
    ];
@endphp

<div class="space-y-5">

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Desvinculaciones</h1>
            <p class="text-sm text-gray-500">Seguimiento de la salida de colaboradores: Talento Humano, Sistemas y Bodega.</p>
        </div>
        <a href="{{ route('admin.desvinculacion.create') }}"
            class="inline-flex items-center justify-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm transition">
            <i class="fas fa-plus text-xs"></i> Nueva solicitud
        </a>
    </div>

    {{-- Resumen / filtros --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
        @foreach ($tarjetas as $clave => [$label, $icono, $color])
            @php $activo = $filtro === $clave; @endphp
            <button type="button" wire:click="$set('filtro', '{{ $activo && $clave !== '' ? '' : $clave }}')"
                aria-pressed="{{ $activo ? 'true' : 'false' }}"
                @class([
                    'p-4 bg-white rounded-xl border shadow-sm flex items-center gap-3 text-left transition',
                    'border-indigo-300 ring-1 ring-indigo-300' => $activo,
                    'border-gray-100 hover:border-gray-200' => !$activo,
                ])>
                <span class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 {{ $color }}"><i class="fas {{ $icono }}"></i></span>
                <span>
                    <span class="block text-xs font-medium text-gray-500">{{ $label }}</span>
                    <span class="block text-xl font-bold text-gray-900 tabular-nums">{{ $stats[$clave] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Búsqueda --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
            <input wire:model.live.debounce.400ms="search" type="search" aria-label="Buscar"
                class="w-full pl-9 pr-8 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"
                placeholder="Buscar por colaborador, cédula o cuadrilla…">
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
            <span class="col-span-3">Colaborador</span>
            <span class="col-span-2">Estado</span>
            <span class="col-span-4">Avance por área</span>
            <span class="col-span-1">Registro</span>
            <span class="col-span-2 text-right">Acciones</span>
        </div>

        <ul class="divide-y divide-gray-100 transition-opacity"
            wire:loading.class.delay="opacity-60" wire:target="search, filtro, limpiarFiltros, gotoPage, nextPage, previousPage">
            @forelse ($solicitudes as $s)
                @php
                    [$etapaLabel, $etapaIcono, $etapaColor] = $s->etapa_info;
                    $tthhOk = $s->devolver_credencial && $s->devolver_uniforme;
                    $sistemasOk = $s->completada;
                    $paso = fn($ok, $label, $detalle, $icono) => compact('ok', 'label', 'detalle', 'icono');
                    $pasos = [
                        $paso($tthhOk, 'TTHH', ($s->devolver_credencial ? 'Credencial ✓' : 'Credencial') . ' · ' . ($s->devolver_uniforme ? 'Uniforme ✓' : 'Uniforme'), 'fa-id-card'),
                        $paso($sistemasOk, 'Sistemas', $sistemasOk ? ($s->equipos_detalle_count ? $s->equipos_detalle_count . ' equipo(s)' . ($s->faltantes_count ? ', ' . $s->faltantes_count . ' faltante(s)' : '') : 'Sin equipos') : 'Pendiente', 'fa-laptop'),
                        $paso($s->descuentos_count > 0, 'Bodega', $s->descuentos_count ? '$ ' . number_format((float) $s->descuentos_sum_valor, 2) : 'Sin descuentos', 'fa-warehouse'),
                    ];
                @endphp
                <li wire:key="sol-{{ $s->id }}" class="grid grid-cols-1 lg:grid-cols-12 gap-3 lg:gap-4 items-center px-4 lg:px-5 py-4 hover:bg-gray-50/60 transition">

                    {{-- Colaborador --}}
                    <div class="lg:col-span-3 flex items-center gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold shrink-0">{{ SD::iniciales($s->user->name ?? null) }}</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate" title="{{ $s->user->name ?? '' }}">{{ $s->user->name ?? 'Colaborador eliminado' }}</p>
                            <p class="text-xs text-gray-500 truncate">
                                <span class="font-mono">{{ $s->user->cedula ?? '—' }}</span>
                                · {{ $s->cuadrilla->cua_nombre ?? 'Sin cuadrilla' }}
                            </p>
                        </div>
                    </div>

                    {{-- Estado --}}
                    <div class="lg:col-span-2">
                        <span class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-md ring-1 ring-inset {{ $etapaColor }}">
                            <i class="fas {{ $etapaIcono }}"></i> {{ $etapaLabel }}
                        </span>
                        @if ($s->comprobante)
                            <span class="mt-1 flex items-center gap-1 text-[11px] text-gray-500"><i class="fas fa-paperclip text-gray-400"></i> Acta firmada</span>
                        @endif
                    </div>

                    {{-- Avance por área --}}
                    <div class="lg:col-span-4 grid grid-cols-3 gap-2">
                        @foreach ($pasos as $p)
                            <div @class([
                                'rounded-lg px-2.5 py-1.5 border text-[11px] leading-tight min-w-0',
                                'bg-emerald-50/60 border-emerald-100' => $p['ok'],
                                'bg-gray-50 border-gray-100' => !$p['ok'],
                            ]) title="{{ $p['label'] }}: {{ $p['detalle'] }}">
                                <span @class(['flex items-center gap-1 font-semibold', 'text-emerald-700' => $p['ok'], 'text-gray-500' => !$p['ok']])>
                                    <i class="fas {{ $p['ok'] ? 'fa-circle-check' : $p['icono'] }} text-[10px]"></i> {{ $p['label'] }}
                                </span>
                                <span class="block text-gray-500 truncate">{{ $p['detalle'] }}</span>
                            </div>
                        @endforeach
                    </div>

                    {{-- Fecha --}}
                    <div class="lg:col-span-1 text-xs text-gray-500" title="{{ $s->created_at?->format('d/m/Y H:i') }}">
                        <span class="lg:block">{{ $s->created_at?->format('d/m/Y') }}</span>
                        <span class="text-[11px] text-gray-400">{{ $s->created_at?->diffForHumans() }}</span>
                    </div>

                    {{-- Acciones según el área del usuario --}}
                    <div class="lg:col-span-2 flex flex-wrap lg:justify-end gap-1.5">
                        @can('gestionarSistemas', $s)
                            <a href="{{ route('admin.desvinculacion.edit', $s) }}" title="Gestionar equipos (Sistemas)"
                                class="inline-flex items-center gap-1.5 px-2.5 h-8 text-xs font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                                <i class="fas fa-laptop-code text-[11px]"></i> Equipos
                            </a>
                        @endcan
                        @can('verBodega', $s)
                            <a href="{{ route('admin.desvinculacion.bodega', $s) }}" title="Descuentos (Bodega)" aria-label="Bodega"
                                class="w-8 h-8 inline-flex items-center justify-center text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition">
                                <i class="fas fa-warehouse text-xs"></i>
                            </a>
                        @endcan
                        @can('view', $s)
                            <a href="{{ route('admin.desvinculacion.show', $s) }}" title="Ver detalle" aria-label="Ver detalle"
                                class="w-8 h-8 inline-flex items-center justify-center text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition">
                                <i class="fas fa-eye text-xs"></i>
                            </a>
                        @endcan
                    </div>
                </li>
            @empty
                <li class="p-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3"><i class="fas fa-folder-open"></i></div>
                    @if ($hayFiltros)
                        <p class="text-sm font-semibold text-gray-900">Sin resultados</p>
                        <button type="button" wire:click="limpiarFiltros" class="mt-2 text-sm text-indigo-600 hover:underline">Limpiar filtros</button>
                    @else
                        <p class="text-sm font-semibold text-gray-900">Aún no hay solicitudes</p>
                        <a href="{{ route('admin.desvinculacion.create') }}" class="mt-2 inline-block text-sm text-indigo-600 hover:underline">Crear la primera solicitud</a>
                    @endif
                </li>
            @endforelse
        </ul>
    </div>

    @if ($solicitudes->hasPages())
        <div>{{ $solicitudes->links() }}</div>
    @endif
</div>
