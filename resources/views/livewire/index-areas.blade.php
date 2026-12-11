@php
    $estilos = [
        'meta' => ['texto' => 'text-emerald-600', 'barra' => 'bg-emerald-500', 'pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'label' => 'En meta'],
        'riesgo' => ['texto' => 'text-amber-600', 'barra' => 'bg-amber-500', 'pill' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'label' => 'En riesgo'],
        'critico' => ['texto' => 'text-rose-600', 'barra' => 'bg-rose-500', 'pill' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'label' => 'Crítico'],
        'sin_dato' => ['texto' => 'text-slate-400', 'barra' => 'bg-slate-300', 'pill' => 'bg-slate-50 text-slate-500 ring-slate-500/20', 'label' => 'Sin evaluar'],
    ];
    $pct = fn($v) => $v === null ? '—' : number_format($v, 1, ',', '.') . '%';
    $iniciales = fn($txt) => collect(preg_split('/[\s:]+/', trim($txt)))->filter()->take(2)->map(fn($p) => mb_substr($p, 0, 1))->implode('');
    $areas = $this->areas;
    $resumen = $this->resumen;
@endphp

<div class="space-y-6"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })">

    {{-- ================= RESUMEN ================= --}}
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        @foreach ([
            ['Áreas', $resumen['areas'], 'fa-sitemap', 'bg-indigo-50 text-indigo-600', null],
            ['Indicadores', $resumen['indicadores'], 'fa-chart-line', 'bg-sky-50 text-sky-600', null],
            ['Cumplimiento ' . $anio, $pct($resumen['cumplimiento']), 'fa-bullseye', 'bg-emerald-50 text-emerald-600', 'Promedio de las áreas evaluadas'],
            ['Sin responsable', $resumen['sin_responsable'], 'fa-user-slash', $resumen['sin_responsable'] ? 'bg-amber-50 text-amber-600' : 'bg-slate-100 text-slate-400', null],
        ] as [$titulo, $valor, $icono, $color, $tip])
            <div class="flex items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm" @if ($tip) title="{{ $tip }}" @endif>
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $color }}"><i class="fas {{ $icono }}"></i></span>
                <div class="min-w-0">
                    <p class="truncate text-xs font-medium text-slate-500">{{ $titulo }}</p>
                    <p class="text-xl font-bold text-slate-900">{{ $valor }}</p>
                </div>
            </div>
        @endforeach
    </section>

    {{-- ================= BARRA DE HERRAMIENTAS ================= --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="relative w-full sm:max-w-xs">
            <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="Buscar área o responsable…"
                class="w-full rounded-xl border-slate-300 py-2 pl-9 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
            <i wire:loading wire:target="search" class="fas fa-circle-notch fa-spin absolute right-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
        </div>

        <div class="flex items-center gap-2">
            <select wire:model.live="orden" aria-label="Ordenar por"
                class="rounded-xl border-slate-300 py-2 pl-3 pr-8 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="nombre">Ordenar: nombre</option>
                <option value="cumplimiento">Ordenar: cumplimiento</option>
                <option value="indicadores">Ordenar: nº indicadores</option>
            </select>

            <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1">
                @foreach (['grid' => ['fa-table-cells-large', 'Tarjetas'], 'list' => ['fa-list', 'Lista']] as $modo => [$icono, $texto])
                    <button type="button" wire:click="$set('viewMode', '{{ $modo }}')" title="Vista {{ strtolower($texto) }}"
                        class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-xs transition {{ $viewMode === $modo ? 'bg-white font-semibold text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700' }}">
                        <i class="fas {{ $icono }}"></i><span class="hidden sm:inline">{{ $texto }}</span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- ================= CONTENIDO ================= --}}
    <div wire:loading.class="opacity-60" wire:target="search,orden,eliminar" class="transition-opacity">
        @if ($areas->isEmpty())
            <div class="flex flex-col items-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
                <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400"><i class="fas fa-sitemap"></i></span>
                @if ($search !== '')
                    <h3 class="text-sm font-semibold text-slate-700">Sin resultados para «{{ $search }}»</h3>
                    <button type="button" wire:click="$set('search', '')" class="mt-3 text-xs font-semibold text-indigo-600 hover:underline">Limpiar búsqueda</button>
                @else
                    <h3 class="text-sm font-semibold text-slate-700">No hay áreas registradas</h3>
                    @if ($puedeGestionar)
                        <a href="{{ route('admin.areas.create') }}" class="mt-4 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Crear la primera área</a>
                    @endif
                @endif
            </div>
        @elseif ($viewMode === 'grid')
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4">
                @foreach ($areas as $area)
                    @php $e = $estilos[$area->estado]; @endphp
                    <article wire:key="area-g-{{ $area->id }}"
                        class="group relative flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-0.5 hover:border-indigo-200 hover:shadow-md">
                        <div class="flex items-start justify-between gap-3">
                            <a href="{{ route('admin.areas.show', $area) }}" class="flex min-w-0 items-center gap-3">
                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 text-sm font-bold text-white shadow-sm">
                                    {{ $iniciales($area->nombre) }}
                                </span>
                                <span class="min-w-0">
                                    <span class="block truncate font-semibold text-slate-900 group-hover:text-indigo-700" title="{{ $area->nombre }}">{{ $area->nombre }}</span>
                                    <span class="block text-xs text-slate-400">{{ $area->indicadores_count }} indicador(es) · {{ $area->auditoria_procesos_count }} auditoría(s)</span>
                                </span>
                            </a>
                            @include('livewire.partials.area-acciones', ['area' => $area])
                        </div>

                        <div class="mt-5">
                            <div class="flex items-baseline justify-between">
                                <span class="text-[11px] font-medium uppercase tracking-wide text-slate-400">Cumplimiento {{ $anio }}</span>
                                <span class="text-lg font-bold tabular-nums {{ $e['texto'] }}">{{ $pct($area->cumplimiento) }}</span>
                            </div>
                            <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $e['barra'] }}" style="width: {{ min($area->cumplimiento ?? 0, 100) }}%"></div>
                            </div>
                            <p class="mt-1 text-[11px] text-slate-400">
                                {{ $area->cumplimiento === null ? 'Sin indicadores evaluados este año' : $area->en_meta . ' de ' . $area->indicadores_count . ' indicadores en meta' }}
                            </p>
                        </div>

                        <div class="mt-5 flex items-center gap-2.5 border-t border-slate-100 pt-4">
                            @if ($area->responsable)
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-semibold text-slate-600">{{ $iniciales($area->responsable->name) }}</span>
                                <span class="min-w-0">
                                    <span class="block text-[10px] font-medium uppercase tracking-wide text-slate-400">Responsable</span>
                                    <span class="block truncate text-xs font-medium text-slate-700" title="{{ $area->responsable->name }}">{{ $area->responsable->name }}</span>
                                </span>
                            @else
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-amber-50 text-xs text-amber-500"><i class="fas fa-user-slash"></i></span>
                                <span class="text-xs italic text-amber-600">Sin responsable asignado</span>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-[11px] uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold">Área</th>
                                <th class="px-5 py-3 font-semibold">Responsable</th>
                                <th class="px-5 py-3 text-center font-semibold">Indicadores</th>
                                <th class="px-5 py-3 font-semibold">Cumplimiento {{ $anio }}</th>
                                <th class="px-5 py-3"><span class="sr-only">Acciones</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($areas as $area)
                                @php $e = $estilos[$area->estado]; @endphp
                                <tr wire:key="area-l-{{ $area->id }}" class="hover:bg-slate-50/70">
                                    <td class="px-5 py-3">
                                        <a href="{{ route('admin.areas.show', $area) }}" class="flex items-center gap-3">
                                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-indigo-500 to-sky-500 text-xs font-bold text-white">{{ $iniciales($area->nombre) }}</span>
                                            <span class="font-semibold text-slate-800 hover:text-indigo-700">{{ $area->nombre }}</span>
                                        </a>
                                    </td>
                                    <td class="px-5 py-3 text-slate-600">
                                        {!! $area->responsable ? e($area->responsable->name) : '<span class="italic text-amber-600">Sin asignar</span>' !!}
                                    </td>
                                    <td class="px-5 py-3 text-center tabular-nums text-slate-600">{{ $area->indicadores_count }}</td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <div class="h-1.5 w-24 overflow-hidden rounded-full bg-slate-100">
                                                <div class="h-full rounded-full {{ $e['barra'] }}" style="width: {{ min($area->cumplimiento ?? 0, 100) }}%"></div>
                                            </div>
                                            <span class="inline-flex rounded-full px-2 py-0.5 text-[11px] font-semibold tabular-nums ring-1 ring-inset {{ $e['pill'] }}">{{ $pct($area->cumplimiento) }}</span>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-right">
                                        @include('livewire.partials.area-acciones', ['area' => $area])
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</div>
