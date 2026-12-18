<div class="space-y-6"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })">

    @php($r = $this->resumen)
    @php($colores = [
        'violet'  => ['bg' => 'bg-violet-50',  'text' => 'text-violet-700',  'dot' => 'bg-violet-500',  'ring' => 'ring-violet-200'],
        'amber'   => ['bg' => 'bg-amber-50',   'text' => 'text-amber-700',   'dot' => 'bg-amber-500',   'ring' => 'ring-amber-200'],
        'emerald' => ['bg' => 'bg-emerald-50', 'text' => 'text-emerald-700', 'dot' => 'bg-emerald-500', 'ring' => 'ring-emerald-200'],
        'gray'    => ['bg' => 'bg-gray-100',   'text' => 'text-gray-600',    'dot' => 'bg-gray-400',    'ring' => 'ring-gray-200'],
    ])

    {{-- Resumen --}}
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Auditorías</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $r['total'] }}</p>
            <div class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-gray-500">
                @foreach (\App\Models\Auditoria::ESTADOS as $clave => $cfg)
                    <span class="inline-flex items-center gap-1">
                        <span class="h-1.5 w-1.5 rounded-full {{ $colores[$cfg['color']]['dot'] }}"></span>
                        {{ $r['por_estado'][$clave] ?? 0 }} {{ mb_strtolower($cfg['label']) }}
                    </span>
                @endforeach
            </div>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Procesos auditados</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">{{ $r['procesos'] }}</p>
            <p class="mt-2 text-[11px] text-gray-500">{{ $r['areas'] }} área(s) involucrada(s)</p>
        </div>
        <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
            <p class="text-xs font-medium text-gray-500">Informes emitidos</p>
            <p class="mt-1 text-2xl font-semibold tabular-nums text-gray-900">
                {{ $r['con_informe'] }}<span class="text-base font-normal text-gray-400"> / {{ $r['procesos'] }}</span>
            </p>
            @php($pct = $r['procesos'] ? round($r['con_informe'] * 100 / $r['procesos']) : 0)
            <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-gray-100">
                <div class="h-full rounded-full bg-indigo-500" style="width: {{ $pct }}%"></div>
            </div>
        </div>
        <div class="rounded-2xl bg-gradient-to-br from-indigo-600 to-indigo-500 p-4 text-white shadow-sm">
            <p class="text-xs font-medium text-indigo-100">Próxima / en curso</p>
            @if ($r['proxima'])
                <a href="{{ route('admin.auditorias.show', $r['proxima']) }}" class="group block">
                    <p class="mt-1 text-2xl font-semibold">Auditoría {{ $r['proxima']->anio }}</p>
                    <p class="mt-2 text-[11px] text-indigo-100">
                        {{ $r['proxima']->periodo }}
                        · {{ $r['proxima']->fecha_inicio->isFuture() ? 'inicia ' . $r['proxima']->fecha_inicio->diffForHumans() : 'en curso' }}
                        <i class="fas fa-arrow-right ml-1 transition group-hover:translate-x-0.5"></i>
                    </p>
                </a>
            @else
                <p class="mt-1 text-sm text-indigo-100">No hay auditorías programadas.</p>
            @endif
        </div>
    </div>

    {{-- Filtros --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" wire:click="$set('estado', '')" @class([
                'rounded-full px-3 py-1.5 text-xs font-medium transition',
                'bg-gray-900 text-white' => $estado === '',
                'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' => $estado !== '',
            ])>Todas</button>
            @foreach (\App\Models\Auditoria::ESTADOS as $clave => $cfg)
                @php($c = $colores[$cfg['color']])
                <button type="button" wire:click="$set('estado', '{{ $clave }}')" @class([
                    'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition',
                    "{$c['bg']} {$c['text']} ring-1 {$c['ring']}" => $estado === $clave,
                    'bg-white text-gray-600 ring-1 ring-gray-200 hover:bg-gray-50' => $estado !== $clave,
                ])>
                    <span class="h-1.5 w-1.5 rounded-full {{ $c['dot'] }}"></span> {{ $cfg['label'] }}
                </button>
            @endforeach
        </div>
        <div class="flex items-center gap-2">
            <select wire:model.live="anio" aria-label="Filtrar por año"
                class="rounded-xl border-gray-200 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                <option value="">Todos los años</option>
                @foreach ($this->anios as $a)
                    <option value="{{ $a }}">{{ $a }}</option>
                @endforeach
            </select>
            @if ($hayFiltros)
                <button type="button" wire:click="limpiarFiltros" class="rounded-xl px-2 py-1.5 text-sm text-gray-500 hover:bg-gray-100">
                    <i class="fas fa-xmark"></i> Limpiar
                </button>
            @endif
        </div>
    </div>

    {{-- Tarjetas --}}
    <div class="relative">
        <div wire:loading.flex wire:target="anio, estado, limpiarFiltros, eliminar"
            class="absolute inset-0 z-10 items-center justify-center rounded-2xl bg-white/60">
            <i class="fas fa-circle-notch fa-spin text-2xl text-indigo-500"></i>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            @forelse ($auditorias as $auditoria)
                @php($c = $colores[$auditoria->estado_color] ?? $colores['gray'])
                @php($avance = $auditoria->procesos_count ? round($auditoria->informes_count * 100 / $auditoria->procesos_count) : 0)
                <article wire:key="auditoria-{{ $auditoria->id }}"
                    class="group flex flex-col rounded-2xl border border-gray-100 bg-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                    <a href="{{ route('admin.auditorias.show', $auditoria) }}" class="flex-1 p-5">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Auditoría interna</p>
                                <p class="text-3xl font-bold tracking-tight text-gray-900">{{ $auditoria->anio }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium {{ $c['bg'] }} {{ $c['text'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $c['dot'] }}"></span> {{ $auditoria->estado_label }}
                            </span>
                        </div>

                        <p class="mt-3 flex items-center gap-2 text-sm text-gray-600">
                            <i class="fas fa-calendar-days text-gray-400"></i> {{ $auditoria->periodo }}
                        </p>

                        <div class="mt-4 grid grid-cols-2 gap-3 text-center">
                            <div class="rounded-xl bg-gray-50 py-2">
                                <p class="text-lg font-semibold tabular-nums text-gray-900">{{ $auditoria->procesos_count }}</p>
                                <p class="text-[11px] text-gray-500">Procesos</p>
                            </div>
                            <div class="rounded-xl bg-gray-50 py-2">
                                <p class="text-lg font-semibold tabular-nums text-gray-900">{{ $auditoria->informes_count }}</p>
                                <p class="text-[11px] text-gray-500">Informes</p>
                            </div>
                        </div>

                        <div class="mt-4">
                            <div class="mb-1 flex justify-between text-[11px] text-gray-500">
                                <span>Avance de informes</span><span class="tabular-nums">{{ $avance }}%</span>
                            </div>
                            <div class="h-1.5 overflow-hidden rounded-full bg-gray-100">
                                <div @class(['h-full rounded-full transition-all', 'bg-emerald-500' => $avance === 100, 'bg-indigo-500' => $avance < 100])
                                    style="width: {{ $avance }}%"></div>
                            </div>
                        </div>
                    </a>

                    @canany(['update', 'delete'], $auditoria)
                        <div class="flex items-center justify-end gap-1 border-t border-gray-100 px-3 py-2">
                            @can('update', $auditoria)
                                <a href="{{ route('admin.auditorias.edit', $auditoria) }}" title="Editar"
                                    class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-500 transition hover:bg-indigo-50 hover:text-indigo-600">
                                    <i class="fas fa-pen mr-1"></i> Editar
                                </a>
                            @endcan
                            @can('delete', $auditoria)
                                <button type="button" title="Eliminar"
                                    x-on:click="Swal.fire({
                                        title: '¿Eliminar la auditoría {{ $auditoria->anio }}?',
                                        html: @js($auditoria->procesos_count
                                            ? "Se eliminarán también <b>{$auditoria->procesos_count} proceso(s)</b> y <b>{$auditoria->informes_count} informe(s)</b> con sus hallazgos.<br><small>Esta acción no se puede deshacer.</small>"
                                            : 'Esta acción no se puede deshacer.'),
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonText: 'Sí, eliminar',
                                        cancelButtonText: 'Cancelar',
                                        confirmButtonColor: '#e11d48',
                                        reverseButtons: true,
                                    }).then((r) => { if (r.isConfirmed) $wire.eliminar({{ $auditoria->id }}) })"
                                    class="rounded-lg px-2.5 py-1.5 text-xs font-medium text-gray-500 transition hover:bg-rose-50 hover:text-rose-600">
                                    <i class="fas fa-trash mr-1"></i> Eliminar
                                </button>
                            @endcan
                        </div>
                    @endcanany
                </article>
            @empty
                <div class="col-span-full rounded-2xl border border-dashed border-gray-200 bg-white px-6 py-14 text-center text-gray-400">
                    <i class="fas fa-clipboard-check mb-3 text-4xl"></i>
                    @if ($hayFiltros)
                        <p class="text-sm">No hay auditorías con esos filtros.</p>
                        <button type="button" wire:click="limpiarFiltros" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">Limpiar filtros</button>
                    @else
                        <p class="text-sm">Aún no hay auditorías planificadas.</p>
                        @can('create', \App\Models\Auditoria::class)
                            <a href="{{ route('admin.auditorias.create') }}" class="mt-2 inline-block text-sm font-medium text-indigo-600 hover:underline">Planificar la primera</a>
                        @endcan
                    @endif
                </div>
            @endforelse
        </div>
    </div>
</div>
