@php
    $estilos = [
        'meta' => [
            'label' => 'En meta',
            'texto' => 'text-emerald-600',
            'dot' => 'bg-emerald-500',
            'pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
            'celda' => 'bg-emerald-100 text-emerald-800 ring-emerald-300',
        ],
        'riesgo' => [
            'label' => 'En riesgo',
            'texto' => 'text-amber-600',
            'dot' => 'bg-amber-500',
            'pill' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
            'celda' => 'bg-amber-100 text-amber-800 ring-amber-300',
        ],
        'critico' => [
            'label' => 'Crítico',
            'texto' => 'text-rose-600',
            'dot' => 'bg-rose-500',
            'pill' => 'bg-rose-50 text-rose-700 ring-rose-600/20',
            'celda' => 'bg-rose-100 text-rose-800 ring-rose-300',
        ],
        'sin_dato' => [
            'label' => 'Sin evaluar',
            'texto' => 'text-slate-500',
            'dot' => 'bg-slate-300',
            'pill' => 'bg-slate-50 text-slate-600 ring-slate-500/20',
            'celda' => 'bg-slate-50 text-slate-600 ring-slate-200',
        ],
    ];

    $pct = fn($v, $d = 1) => $v === null ? '—' : number_format($v, $d, ',', '.') . '%';
    $num = function ($v) {
        if ($v === null) {
            return '—';
        }
        $txt = number_format($v, 2, ',', '.');
        return str_contains($txt, ',') ? rtrim(rtrim($txt, '0'), ',') : $txt;
    };
    $estadoGlobal = \App\Services\IndicadoresDashboardService::estado(
        $resumen['cumplimiento'] === null ? null : $resumen['cumplimiento'] / 100,
    );
    $delta =
        $resumen['cumplimiento'] !== null && $resumen['cumplimiento_anterior'] !== null
            ? round($resumen['cumplimiento'] - $resumen['cumplimiento_anterior'], 1)
            : null;
    $corte = $panel['corte'];
    $hayFiltros = $selectedArea !== 'todas' || $selectedFrecuencia !== 'todas';
    $sinDatos = $resumen['total'] === 0;
@endphp

<div class="relative space-y-6 text-slate-800">

    {{-- Indicador de carga --}}
    <div wire:loading.delay class="fixed inset-x-0 top-0 z-50 h-1 bg-sky-100 print:hidden">
        <div class="h-full w-full animate-pulse bg-gradient-to-r from-sky-400 via-indigo-500 to-sky-400"></div>
    </div>

    {{-- ================= ENCABEZADO + FILTROS ================= --}}
    <header class="flex flex-col gap-4 xl:flex-row xl:items-end xl:justify-between">
        <div class="flex items-start gap-3">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-sky-500 to-indigo-600 text-white shadow-sm">
                <i class="fas fa-chart-line"></i>
            </div>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Resumen Ejecutivo de Indicadores</h1>
                <p class="text-xs text-slate-500">
                    Salud operativa, cumplimiento de metas y comparativa interanual
                    · <span class="font-medium text-slate-600">
                        @if ($corte === 0)
                            Sin meses cerrados en {{ $selectedAnio }}
                        @else
                            Corte al cierre de {{ $meses[$corte - 1] }} {{ $selectedAnio }}
                        @endif
                    </span>
                </p>
            </div>
        </div>

        <div class="flex flex-wrap items-end gap-2 print:hidden">
            <label class="block">
                <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500">Año</span>
                <select wire:model.live="selectedAnio"
                    class="rounded-lg border-slate-300 bg-white py-1.5 pl-3 pr-8 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500">
                    @foreach ($this->anios as $anio)
                        <option value="{{ $anio }}">{{ $anio }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500">Área</span>
                <select wire:model.live="selectedArea"
                    class="min-w-[10rem] rounded-lg border-slate-300 bg-white py-1.5 pl-3 pr-8 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500">
                    <option value="todas">Todas las áreas</option>
                    @foreach ($catalogos['areas'] as $area)
                        <option value="{{ $area->id }}">{{ $area->nombre }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block">
                <span class="mb-1 block text-[10px] font-semibold uppercase tracking-wide text-slate-500">Frecuencia</span>
                <select wire:model.live="selectedFrecuencia"
                    class="rounded-lg border-slate-300 bg-white py-1.5 pl-3 pr-8 text-sm shadow-sm focus:border-sky-500 focus:ring-sky-500">
                    <option value="todas">Todas</option>
                    @foreach ($catalogos['frecuencias'] as $f)
                        <option value="{{ $f->id }}">{{ $f->nombre }}</option>
                    @endforeach
                </select>
            </label>

            @if ($hayFiltros)
                <button type="button" wire:click="resetFiltros"
                    class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-xs font-medium text-slate-600 hover:bg-slate-100">
                    <i class="fas fa-xmark"></i> Limpiar
                </button>
            @endif

            <button type="button" wire:click="refrescar" title="Recalcular con los datos más recientes"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 shadow-sm hover:bg-slate-50">
                <i class="fas fa-rotate-right" wire:loading.class="animate-spin" wire:target="refrescar"></i>
            </button>
            <button type="button" onclick="window.print()" title="Imprimir / exportar a PDF"
                class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-600 shadow-sm hover:bg-slate-50">
                <i class="fas fa-print"></i>
            </button>
        </div>
    </header>

    @if ($sinDatos)
        {{-- ================= ESTADO VACÍO ================= --}}
        <div class="flex flex-col items-center justify-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400">
                <i class="fas fa-chart-pie"></i>
            </div>
            <h3 class="text-sm font-semibold text-slate-700">No hay indicadores para los filtros seleccionados</h3>
            <p class="mt-1 max-w-md text-xs text-slate-500">
                El año, área o frecuencia elegidos no tienen indicadores registrados. Prueba con otra combinación.
            </p>
            @if ($hayFiltros)
                <button type="button" wire:click="resetFiltros"
                    class="mt-4 rounded-lg bg-sky-600 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-700">
                    Quitar filtros
                </button>
            @endif
        </div>
    @else
        <div wire:loading.class="opacity-60" wire:target="selectedAnio,selectedArea,selectedFrecuencia,resetFiltros,refrescar"
            class="space-y-6 transition-opacity">

            {{-- ================= KPIs ================= --}}
            <section class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                {{-- Cumplimiento global --}}
                <div class="col-span-2 flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm lg:col-span-1">
                    @php
                        $anillo = min(max($resumen['cumplimiento'] ?? 0, 0), 100);
                        $colorAnillo = [
                            'meta' => '#10b981',
                            'riesgo' => '#f59e0b',
                            'critico' => '#f43f5e',
                            'sin_dato' => '#cbd5e1',
                        ][$estadoGlobal];
                    @endphp
                    <svg viewBox="0 0 36 36" class="h-14 w-14 shrink-0 -rotate-90">
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="#f1f5f9" stroke-width="3.5" />
                        <circle cx="18" cy="18" r="15.9" fill="none" stroke="{{ $colorAnillo }}" stroke-width="3.5"
                            stroke-linecap="round" stroke-dasharray="{{ $anillo }} 100" />
                    </svg>
                    <div class="min-w-0">
                        <p class="text-xs font-medium text-slate-500">Cumplimiento global</p>
                        <p class="text-2xl font-black {{ $estilos[$estadoGlobal]['texto'] }}">{{ $pct($resumen['cumplimiento']) }}</p>
                        @if ($delta !== null)
                            <p class="text-[11px] font-medium {{ $delta >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                <i class="fas {{ $delta >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}"></i>
                                {{ $delta >= 0 ? '+' : '' }}{{ number_format($delta, 1, ',', '.') }} pp vs {{ $selectedAnio - 1 }}
                            </p>
                        @else
                            <p class="text-[11px] text-slate-400">Sin comparativo {{ $selectedAnio - 1 }}</p>
                        @endif
                    </div>
                </div>

                {{-- En meta --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-slate-500">En meta</p>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-emerald-50 text-xs text-emerald-600"><i class="fas fa-bullseye"></i></span>
                    </div>
                    <p class="mt-1 text-2xl font-black text-slate-900">
                        {{ $resumen['en_meta'] }}<span class="text-sm font-semibold text-slate-400"> / {{ $resumen['evaluados'] }}</span>
                    </p>
                    @php $pMeta = $resumen['evaluados'] ? $resumen['en_meta'] / $resumen['evaluados'] * 100 : 0; @endphp
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-emerald-500" style="width: {{ $pMeta }}%"></div>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">{{ $pct($pMeta, 0) }} de los evaluados</p>
                </div>

                {{-- Fuera de meta --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-slate-500">Fuera de meta</p>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-rose-50 text-xs text-rose-600"><i class="fas fa-triangle-exclamation"></i></span>
                    </div>
                    <p class="mt-1 text-2xl font-black text-rose-600">{{ $resumen['en_riesgo'] + $resumen['critico'] }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5 text-[11px]">
                        <span class="inline-flex items-center gap-1 rounded-md bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>{{ $resumen['en_riesgo'] }} en riesgo
                        </span>
                        <span class="inline-flex items-center gap-1 rounded-md bg-rose-50 px-1.5 py-0.5 font-medium text-rose-700">
                            <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span>{{ $resumen['critico'] }} críticos
                        </span>
                    </div>
                </div>

                {{-- Cobertura de reporte --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-slate-500">Cobertura de reporte</p>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-sky-50 text-xs text-sky-600"><i class="fas fa-clipboard-check"></i></span>
                    </div>
                    @php
                        $cob = $resumen['cobertura'];
                        $colorCob = $cob === null ? 'bg-slate-300' : ($cob >= 90 ? 'bg-emerald-500' : ($cob >= 70 ? 'bg-amber-500' : 'bg-rose-500'));
                    @endphp
                    <p class="mt-1 text-2xl font-black text-slate-900">{{ $pct($cob, 0) }}</p>
                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {{ $colorCob }}" style="width: {{ $cob ?? 0 }}%"></div>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">
                        {{ $resumen['reportados'] }} de {{ $resumen['esperados'] }} reportes esperados
                    </p>
                </div>

                {{-- Sin evaluar --}}
                <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
                    <div class="flex items-center justify-between">
                        <p class="text-xs font-medium text-slate-500">Sin evaluar</p>
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg bg-slate-100 text-xs text-slate-500"><i class="fas fa-hourglass-half"></i></span>
                    </div>
                    <p class="mt-1 text-2xl font-black text-slate-900">
                        {{ $resumen['sin_dato'] }}<span class="text-sm font-semibold text-slate-400"> / {{ $resumen['total'] }}</span>
                    </p>
                    <p class="mt-2 text-[11px] leading-snug text-slate-400">Sin resultado anual o sin meta definida</p>
                </div>
            </section>

            {{-- ================= TENDENCIA + SEMÁFORO ================= --}}
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-8">
                    <div class="mb-3 flex items-start justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-bold text-slate-900">Tendencia de cumplimiento mensual</h2>
                            <p class="text-xs text-slate-500">Promedio del % de cumplimiento de los indicadores reportados cada mes</p>
                        </div>
                    </div>
                    <div class="h-72">
                        <div wire:ignore class="h-full"><canvas id="tendenciaChart"></canvas></div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-4">
                    <h2 class="text-sm font-bold text-slate-900">Semáforo de indicadores</h2>
                    <p class="text-xs text-slate-500">Estado anual · {{ $selectedAnio }}</p>
                    <div class="relative mt-3 h-64">
                        <div wire:ignore class="h-full"><canvas id="semaforoChart"></canvas></div>
                        <div class="pointer-events-none absolute inset-x-0 top-[38%] -translate-y-1/2 text-center">
                            <p class="text-3xl font-black text-slate-900">{{ $resumen['total'] }}</p>
                            <p class="text-[10px] uppercase tracking-wide text-slate-400">indicadores</p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- ================= MATRIZ DE SALUD OPERATIVA ================= --}}
            <section x-data="{ q: '', estado: 'todos' }" class="rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-col gap-3 border-b border-slate-100 p-5 lg:flex-row lg:items-center lg:justify-between">
                    <div>
                        <h2 class="text-sm font-bold text-slate-900">Matriz de salud operativa</h2>
                        <p class="text-xs text-slate-500">Cumplimiento por mes · selecciona un indicador para analizarlo</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 print:hidden">
                        <div class="relative">
                            <i class="fas fa-magnifying-glass pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                            <input type="search" x-model.debounce.150ms="q" placeholder="Buscar indicador o área…"
                                class="w-56 rounded-lg border-slate-300 py-1.5 pl-8 text-xs focus:border-sky-500 focus:ring-sky-500">
                        </div>
                        <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-[11px] font-medium">
                            @foreach (['todos' => 'Todos', 'critico' => 'Críticos', 'riesgo' => 'Riesgo', 'meta' => 'En meta', 'sin_dato' => 'Sin evaluar'] as $clave => $texto)
                                <button type="button" x-on:click="estado = '{{ $clave }}'"
                                    :class="estado === '{{ $clave }}' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-700'"
                                    class="rounded-md px-2.5 py-1 transition">{{ $texto }}</button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="max-h-[32rem] overflow-auto">
                    <table class="w-full border-separate border-spacing-0 text-[11px]">
                        <thead class="sticky top-0 z-20 bg-slate-50 text-slate-500">
                            <tr>
                                <th class="sticky left-0 z-10 min-w-[14rem] border-b border-slate-200 bg-slate-50 px-4 py-2 text-left font-semibold">Indicador</th>
                                @foreach ($meses as $i => $m)
                                    <th class="border-b border-slate-200 px-1 py-2 text-center font-semibold {{ $i + 1 > $corte ? 'text-slate-300' : '' }}">{{ $m }}</th>
                                @endforeach
                                <th class="border-b border-slate-200 px-2 py-2 text-center font-semibold">Anual</th>
                                <th class="border-b border-slate-200 px-2 py-2 text-center font-semibold" title="Variación del cumplimiento vs año anterior">Δ {{ $selectedAnio - 1 }}</th>
                                <th class="border-b border-slate-200 px-3 py-2 text-center font-semibold">Reportes</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($panel['indicadores'] as $ind)
                                @php $activo = (int) $selectedIndicadorId === $ind['id']; @endphp
                                <tr wire:key="fila-{{ $ind['id'] }}"
                                    wire:click="selectIndicador({{ $ind['id'] }})"
                                    data-buscar="{{ mb_strtolower($ind['nombre'] . ' ' . $ind['area']) }}"
                                    data-estado="{{ $ind['estado'] }}"
                                    x-show="(!q || $el.dataset.buscar.includes(q.toLowerCase())) && (estado === 'todos' || $el.dataset.estado === estado)"
                                    class="group cursor-pointer {{ $activo ? 'bg-sky-50' : 'hover:bg-slate-50' }}">
                                    <td class="sticky left-0 z-10 border-b border-slate-100 px-4 py-2 {{ $activo ? 'bg-sky-50 shadow-[inset_3px_0_0_#0284c7]' : 'bg-white group-hover:bg-slate-50' }}">
                                        <div class="flex items-center gap-2">
                                            <span class="h-2 w-2 shrink-0 rounded-full {{ $estilos[$ind['estado']]['dot'] }}"></span>
                                            <span class="max-w-[13rem] truncate font-semibold text-slate-700" title="{{ $ind['nombre'] }}">{{ $ind['nombre'] }}</span>
                                        </div>
                                        <div class="ml-4 mt-0.5 flex items-center gap-1 text-[10px] text-slate-400">
                                            <span class="max-w-[8rem] truncate">{{ $ind['area'] }}</span> · {{ $ind['frecuencia'] }}
                                            <span title="{{ $ind['descendente'] ? 'Descendente: menor es mejor' : 'Ascendente: mayor es mejor' }}"
                                                class="font-bold {{ $ind['descendente'] ? 'text-violet-500' : 'text-sky-500' }}">{{ $ind['descendente'] ? '↓' : '↑' }}</span>
                                        </div>
                                    </td>

                                    @foreach ($ind['meses'] as $mes => $celda)
                                        @php
                                            if (!$celda['aplica']) {
                                                $clase = 'text-slate-200';
                                                $texto = '·';
                                                $tip = 'No aplica según la frecuencia';
                                            } elseif ($celda['valor'] === null) {
                                                $clase = $celda['vencido']
                                                    ? 'border border-dashed border-rose-300 bg-white text-rose-400'
                                                    : 'bg-slate-50 text-slate-300';
                                                $texto = $celda['vencido'] ? '!' : '–';
                                                $tip = $celda['vencido'] ? 'Reporte faltante' : 'Pendiente';
                                            } else {
                                                $clase = 'ring-1 ring-inset ' . $estilos[$celda['estado']]['celda'];
                                                $texto = $num($celda['valor']);
                                                $tip = $celda['ratio'] !== null
                                                    ? 'Valor ' . $texto . ' · ' . $pct($celda['ratio'] * 100, 0) . ' de cumplimiento'
                                                    : 'Valor ' . $texto . ' · sin meta definida';
                                            }
                                        @endphp
                                        <td class="border-b border-slate-100 p-0.5 text-center">
                                            <div title="{{ $tip }}" class="mx-auto min-w-[2.5rem] rounded-md px-1 py-1 text-[10px] font-bold tabular-nums {{ $clase }}">{{ $texto }}</div>
                                        </td>
                                    @endforeach

                                    <td class="border-b border-slate-100 px-2 py-1 text-center">
                                        <span title="Resultado {{ $num($ind['resultado']) }} · Meta {{ $num($ind['meta']) }}"
                                            class="inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 ring-inset {{ $estilos[$ind['estado']]['pill'] }}">
                                            {{ $ind['ratio'] === null ? 'S/E' : $pct($ind['ratio'] * 100, 0) }}
                                        </span>
                                    </td>
                                    <td class="border-b border-slate-100 px-2 py-1 text-center font-semibold tabular-nums">
                                        @if ($ind['variacion'] === null)
                                            <span class="text-slate-300">—</span>
                                        @else
                                            <span class="{{ $ind['variacion'] >= 0 ? 'text-emerald-600' : 'text-rose-600' }}">
                                                {{ $ind['variacion'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($ind['variacion']), 1, ',', '.') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="border-b border-slate-100 px-3 py-1 text-center tabular-nums text-slate-500">
                                        @if ($ind['esperados'] > 0)
                                            <span class="{{ $ind['reportados'] < $ind['esperados'] ? 'font-semibold text-rose-600' : 'text-slate-600' }}">{{ $ind['reportados'] }}</span>/{{ $ind['esperados'] }}
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex flex-wrap items-center gap-x-4 gap-y-2 border-t border-slate-100 px-5 py-3 text-[10px] text-slate-500">
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded bg-emerald-100 ring-1 ring-emerald-300"></span> ≥100% de la meta</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded bg-amber-100 ring-1 ring-amber-300"></span> 85–99%</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded bg-rose-100 ring-1 ring-rose-300"></span> &lt;85%</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded border border-dashed border-rose-300 bg-white"></span> <b class="text-rose-400">!</b> Reporte faltante</span>
                    <span class="flex items-center gap-1"><span class="h-2.5 w-2.5 rounded bg-slate-50 ring-1 ring-slate-200"></span> – Pendiente</span>
                    <span class="flex items-center gap-1"><b class="text-slate-300">·</b> No aplica</span>
                    <span class="flex items-center gap-1"><b class="text-sky-500">↑</b> mayor es mejor <b class="ml-1 text-violet-500">↓</b> menor es mejor</span>
                </div>
            </section>

            {{-- ================= DETALLE DEL INDICADOR ================= --}}
            @if ($detalle)
                <section id="detalle" class="grid scroll-mt-20 grid-cols-1 gap-6 lg:grid-cols-12">
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-8">
                        <div class="mb-3 flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="text-[10px] font-semibold uppercase tracking-wide text-sky-600">Comparativa interanual</p>
                                <h2 class="truncate text-sm font-bold text-slate-900" title="{{ $detalle['nombre'] }}">{{ $detalle['nombre'] }}</h2>
                                <p class="text-xs text-slate-500">{{ $detalle['area'] }} · {{ $detalle['frecuencia'] }} · {{ $detalle['descendente'] ? '↓ menor es mejor' : '↑ mayor es mejor' }}</p>
                            </div>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold ring-1 ring-inset {{ $estilos[$detalle['estado']]['pill'] }}">
                                <span class="h-1.5 w-1.5 rounded-full {{ $estilos[$detalle['estado']]['dot'] }}"></span>
                                {{ $estilos[$detalle['estado']]['label'] }}
                            </span>
                        </div>
                        <div class="h-72">
                            <div wire:ignore class="h-full"><canvas id="interanualChart"></canvas></div>
                        </div>
                    </div>

                    <div class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm lg:col-span-4">
                        <h3 class="text-sm font-bold text-slate-900">Ficha del indicador</h3>
                        <dl class="mt-3 grid grid-cols-2 gap-3">
                            @foreach ([
                                ['Meta', $num($detalle['meta']), null],
                                ['Resultado anual', $num($detalle['resultado']), null],
                                ['Cumplimiento', $detalle['ratio'] === null ? '—' : $pct($detalle['ratio'] * 100), $estilos[$detalle['estado']]['texto']],
                                ['Vs ' . ($selectedAnio - 1), $detalle['variacion'] === null ? '—' : ($detalle['variacion'] >= 0 ? '+' : '') . number_format($detalle['variacion'], 1, ',', '.') . ' pp', $detalle['variacion'] === null ? null : ($detalle['variacion'] >= 0 ? 'text-emerald-600' : 'text-rose-600')],
                                ['Promedio mensual', $num($detalle['promedio']), null],
                                ['Mejor mes', $detalle['mejor_mes'] ? $meses[$detalle['mejor_mes'] - 1] : '—', null],
                                ['Último reporte', $detalle['ultimo_mes'] ? $meses[$detalle['ultimo_mes'] - 1] : '—', null],
                                ['Reportes', $detalle['esperados'] ? $detalle['reportados'] . ' / ' . $detalle['esperados'] : '—', $detalle['reportados'] < $detalle['esperados'] ? 'text-rose-600' : null],
                            ] as [$etiqueta, $valor, $color])
                                <div class="rounded-xl bg-slate-50 px-3 py-2">
                                    <dt class="text-[10px] font-medium uppercase tracking-wide text-slate-400">{{ $etiqueta }}</dt>
                                    <dd class="text-sm font-bold tabular-nums {{ $color ?? 'text-slate-800' }}">{{ $valor }}</dd>
                                </div>
                            @endforeach
                        </dl>

                        <div class="mt-4 space-y-2 text-xs text-slate-600">
                            @if ($detalle['responsable'])
                                <p><i class="fas fa-user-tie w-4 text-slate-400"></i> <span class="font-medium">{{ $detalle['responsable'] }}</span></p>
                            @endif
                            <p><i class="fas fa-calculator w-4 text-slate-400"></i> <span class="italic">{{ $detalle['forma_calculo'] ?: 'Fórmula no registrada' }}</span></p>
                            @if ($detalle['accion_tomar'])
                                <div class="rounded-lg border border-amber-200 bg-amber-50 p-2.5 text-amber-800">
                                    <p class="font-semibold"><i class="fas fa-lightbulb"></i> Acción registrada</p>
                                    <p class="mt-0.5">{{ $detalle['accion_tomar'] }}</p>
                                </div>
                            @endif
                            @if ($detalle['observacion'])
                                <div class="rounded-lg border border-slate-200 bg-slate-50 p-2.5">
                                    <p class="font-semibold text-slate-700"><i class="fas fa-note-sticky"></i> Observación {{ $selectedAnio }}</p>
                                    <p class="mt-0.5">{{ $detalle['observacion'] }}</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- ================= ÁREAS + COBERTURA ================= --}}
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900">Cumplimiento promedio por área</h2>
                    <p class="mb-3 text-xs text-slate-500">Ranking departamental (% vs meta)</p>
                    <div style="height: {{ max(240, count($panel['areas']) * 34 + 40) }}px">
                        <div wire:ignore class="h-full"><canvas id="rankingChart"></canvas></div>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                    <h2 class="text-sm font-bold text-slate-900">Disciplina de reporte</h2>
                    <p class="mb-3 text-xs text-slate-500">Seguimientos registrados vs faltantes en meses ya cerrados</p>
                    <div class="h-64">
                        <div wire:ignore class="h-full"><canvas id="coberturaChart"></canvas></div>
                    </div>
                </div>
            </section>

            {{-- ================= MEJORES / ALERTAS ================= --}}
            <section class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                @foreach ([
                    ['titulo' => 'Indicadores destacados', 'sub' => 'Mayor cumplimiento anual', 'ids' => $panel['mejores'], 'icono' => 'fa-trophy text-emerald-500', 'vacio' => 'Aún no hay indicadores evaluados.'],
                    ['titulo' => 'Requieren atención', 'sub' => 'Menor cumplimiento, por debajo de la meta', 'ids' => $panel['alertas'], 'icono' => 'fa-bell text-rose-500', 'vacio' => 'Todos los indicadores evaluados están en meta.'],
                ] as $lista)
                    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                        <div class="mb-3 flex items-center gap-2">
                            <i class="fas {{ $lista['icono'] }}"></i>
                            <div>
                                <h2 class="text-sm font-bold text-slate-900">{{ $lista['titulo'] }}</h2>
                                <p class="text-xs text-slate-500">{{ $lista['sub'] }}</p>
                            </div>
                        </div>
                        <ul class="divide-y divide-slate-100">
                            @forelse ($lista['ids'] as $pos => $id)
                                @php $it = $panel['indicadores'][$id]; @endphp
                                <li wire:key="lista-{{ $loop->parent->index }}-{{ $id }}">
                                    <button type="button" wire:click="selectIndicador({{ $id }})"
                                        x-on:click="$nextTick(() => document.getElementById('detalle')?.scrollIntoView({ behavior: 'smooth' }))"
                                        class="flex w-full items-center gap-3 rounded-lg px-2 py-2 text-left hover:bg-slate-50">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-100 text-[10px] font-bold text-slate-500">{{ $pos + 1 }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-xs font-semibold text-slate-700">{{ $it['nombre'] }}</span>
                                            <span class="block truncate text-[10px] text-slate-400">{{ $it['area'] }}</span>
                                        </span>
                                        <span class="w-24 shrink-0">
                                            <span class="block h-1.5 overflow-hidden rounded-full bg-slate-100">
                                                <span class="block h-full rounded-full {{ $estilos[$it['estado']]['dot'] }}" style="width: {{ min($it['ratio'] * 100, 100) }}%"></span>
                                            </span>
                                        </span>
                                        <span class="w-14 shrink-0 text-right text-xs font-bold tabular-nums {{ $estilos[$it['estado']]['texto'] }}">{{ $pct($it['ratio'] * 100, 0) }}</span>
                                    </button>
                                </li>
                            @empty
                                <li class="py-6 text-center text-xs text-slate-400">{{ $lista['vacio'] }}</li>
                            @endforelse
                        </ul>
                    </div>
                @endforeach
            </section>
        </div>
    @endif
</div>

@assets
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endassets

@script
    <script>
        const MESES = @json($meses);
        const COLOR = {
            meta: '#10b981',
            riesgo: '#f59e0b',
            critico: '#f43f5e',
            sin_dato: '#cbd5e1',
            primario: '#0284c7',
            anterior: '#94a3b8',
            grid: '#f1f5f9',
            texto: '#64748b',
        };
        const charts = {};

        const fmt = (v, d = 1) => (v === null || v === undefined) ? '—' :
            Number(v).toLocaleString('es-EC', { maximumFractionDigits: d });

        const tooltip = (extra = {}) => ({
            backgroundColor: '#0f172a',
            padding: 10,
            cornerRadius: 8,
            titleFont: { weight: '600' },
            ...extra,
        });

        const leyenda = {
            position: 'bottom',
            labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 14, color: '#475569', font: { size: 11 } },
        };

        const ejes = (y = {}) => ({
            x: { grid: { display: false }, ticks: { color: COLOR.texto } },
            y: { beginAtZero: true, border: { display: false }, grid: { color: COLOR.grid }, ticks: { color: COLOR.texto }, ...y },
        });

        const lineaFija = (label, valor, color, dash) => ({
            label,
            data: Array(12).fill(valor),
            borderColor: color,
            borderDash: dash,
            borderWidth: 1.5,
            pointRadius: 0,
            pointHoverRadius: 0,
            fill: false,
        });

        const degradado = (color) => ({ chart }) => {
            const { ctx, chartArea } = chart;
            if (!chartArea) return color + '22';
            const g = ctx.createLinearGradient(0, chartArea.top, 0, chartArea.bottom);
            g.addColorStop(0, color + '40');
            g.addColorStop(1, color + '00');
            return g;
        };

        const configuraciones = {
            tendenciaChart: (g) => ({
                type: 'line',
                data: {
                    labels: MESES,
                    datasets: [{
                            label: `Cumplimiento ${g.anio}`,
                            data: g.tendencia.actual,
                            borderColor: COLOR.primario,
                            backgroundColor: degradado(COLOR.primario),
                            fill: true,
                            tension: 0.35,
                            borderWidth: 2.5,
                            pointRadius: 3,
                            pointBackgroundColor: COLOR.primario,
                            spanGaps: true,
                        },
                        {
                            label: `${g.anio - 1}`,
                            data: g.tendencia.anterior,
                            borderColor: COLOR.anterior,
                            borderDash: [4, 4],
                            borderWidth: 1.5,
                            tension: 0.35,
                            pointRadius: 0,
                            spanGaps: true,
                        },
                        lineaFija('Meta 100%', 100, COLOR.meta, [6, 4]),
                        lineaFija('Umbral riesgo 85%', 85, COLOR.riesgo, [2, 3]),
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: leyenda,
                        tooltip: tooltip({
                            filter: (i) => i.datasetIndex < 2,
                            callbacks: { label: (i) => ` ${i.dataset.label}: ${fmt(i.raw)}%` },
                        }),
                    },
                    scales: ejes({ suggestedMax: 110, ticks: { color: COLOR.texto, callback: (v) => `${v}%` } }),
                },
            }),

            semaforoChart: (g) => ({
                type: 'doughnut',
                data: {
                    labels: ['En meta', 'En riesgo', 'Crítico', 'Sin evaluar'],
                    datasets: [{
                        data: g.semaforo,
                        backgroundColor: [COLOR.meta, COLOR.riesgo, COLOR.critico, COLOR.sin_dato],
                        borderColor: '#fff',
                        borderWidth: 3,
                        hoverOffset: 6,
                    }],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: leyenda,
                        tooltip: tooltip({
                            callbacks: {
                                label: (i) => {
                                    const total = i.dataset.data.reduce((a, b) => a + b, 0) || 1;
                                    return ` ${i.label}: ${i.raw} (${fmt(i.raw / total * 100, 0)}%)`;
                                },
                            },
                        }),
                    },
                },
            }),

            interanualChart: (g) => g.indicador && ({
                type: 'line',
                data: {
                    labels: MESES,
                    datasets: [{
                            label: `${g.anio}`,
                            data: g.indicador.actual,
                            borderColor: COLOR.primario,
                            backgroundColor: degradado(COLOR.primario),
                            fill: true,
                            tension: 0.3,
                            borderWidth: 2.5,
                            spanGaps: true,
                            pointRadius: 5,
                            pointHoverRadius: 7,
                            pointBorderColor: '#fff',
                            pointBorderWidth: 2,
                            pointBackgroundColor: g.indicador.estados.map((e) => COLOR[e] ?? COLOR.primario),
                        },
                        {
                            label: `${g.anio - 1}`,
                            data: g.indicador.anterior,
                            borderColor: COLOR.anterior,
                            borderDash: [4, 4],
                            borderWidth: 1.5,
                            tension: 0.3,
                            pointRadius: 2,
                            spanGaps: true,
                        },
                        ...(g.indicador.meta !== null ?
                            [lineaFija(`Meta (${fmt(g.indicador.meta, 2)}) ${g.indicador.descendente ? '↓' : '↑'}`,
                                g.indicador.meta, COLOR.critico, [6, 4])] : []),
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: leyenda,
                        tooltip: tooltip({
                            callbacks: { label: (i) => ` ${i.dataset.label}: ${fmt(i.raw, 2)}` },
                        }),
                    },
                    scales: ejes({ beginAtZero: false }),
                },
            }),

            rankingChart: (g) => ({
                type: 'bar',
                data: {
                    labels: g.areas.map((a) => a.nombre),
                    datasets: [{
                        data: g.areas.map((a) => a.promedio),
                        backgroundColor: g.areas.map((a) => COLOR[a.estado] + 'cc'),
                        borderColor: g.areas.map((a) => COLOR[a.estado]),
                        borderWidth: 1,
                        borderRadius: 6,
                        maxBarThickness: 22,
                    }],
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: tooltip({
                            callbacks: {
                                label: (i) => {
                                    const a = g.areas[i.dataIndex];
                                    return [` Cumplimiento: ${fmt(a.promedio)}%`, ` ${a.en_meta} de ${a.total} indicadores en meta`];
                                },
                            },
                        }),
                    },
                    scales: {
                        x: {
                            beginAtZero: true,
                            suggestedMax: 110,
                            border: { display: false },
                            grid: { color: (c) => c.tick?.value === 100 ? COLOR.meta : COLOR.grid, lineWidth: (c) => c.tick?.value === 100 ? 1.5 : 1 },
                            ticks: { color: COLOR.texto, callback: (v) => `${v}%` },
                        },
                        y: { grid: { display: false }, ticks: { color: '#334155', font: { weight: '500' } } },
                    },
                },
            }),

            coberturaChart: (g) => ({
                type: 'bar',
                data: {
                    labels: MESES,
                    datasets: [{
                            label: 'Reportados',
                            data: g.cobertura.reportados,
                            backgroundColor: COLOR.primario + 'cc',
                            borderRadius: 4,
                            stack: 'r',
                        },
                        {
                            label: 'Faltantes',
                            data: g.cobertura.pendientes,
                            backgroundColor: COLOR.critico + '66',
                            borderRadius: 4,
                            stack: 'r',
                        },
                    ],
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: leyenda,
                        tooltip: tooltip({
                            callbacks: {
                                footer: (items) => {
                                    const [ok = 0, falta = 0] = items.map((i) => i.raw ?? 0);
                                    const total = ok + falta;
                                    return total ? `Cobertura: ${fmt(ok / total * 100, 0)}%` : '';
                                },
                            },
                        }),
                    },
                    scales: {
                        x: { stacked: true, grid: { display: false }, ticks: { color: COLOR.texto } },
                        y: { stacked: true, beginAtZero: true, border: { display: false }, grid: { color: COLOR.grid }, ticks: { color: COLOR.texto, precision: 0 } },
                    },
                },
            }),
        };

        // Crea, actualiza o destruye cada gráfica según exista su <canvas> en el DOM actual.
        function upsert(id, config) {
            const el = document.getElementById(id);
            let chart = charts[id];

            if (chart && (!el || chart.canvas !== el || !chart.canvas.isConnected)) {
                chart.destroy();
                delete charts[id];
                chart = null;
            }
            if (!el || !config) return;

            if (!chart) {
                Chart.getChart(el)?.destroy();
                charts[id] = new Chart(el, config);
                return;
            }

            chart.data = config.data;
            chart.options = config.options;
            chart.update();
        }

        function pintar(graficas) {
            if (!graficas || typeof Chart === 'undefined') return;
            requestAnimationFrame(() => {
                Object.entries(configuraciones).forEach(([id, build]) => upsert(id, build(graficas)));
            });
        }

        pintar(@json($graficas));

        $wire.on('executive-charts', (evento) => {
            const datos = Array.isArray(evento) ? evento[0] : evento;
            pintar(datos?.graficas ?? datos);
        });

        document.addEventListener('livewire:navigating', () => {
            Object.values(charts).forEach((c) => c.destroy());
        }, { once: true });
    </script>
@endscript
