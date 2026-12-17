@php
    use App\Livewire\Admin\IndumentariaIndex;
    use App\Models\Indumentaria;

    $selectClass = 'w-full py-2 pl-3 pr-8 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition';

    $kpis = [
        ['Prendas', $totalPrendas, 'fa-shirt', 'bg-indigo-50 text-indigo-600', 'Productos que cumplen los filtros'],
        ['Stock total', $totalStock, 'fa-boxes-stacked', 'bg-slate-100 text-slate-600', 'Nuevo + usado'],
        ['Stock nuevo', $totalNuevo, 'fa-certificate', 'bg-sky-50 text-sky-600', null],
        ['Stock usado', $totalUsado, 'fa-recycle', 'bg-amber-50 text-amber-600', null],
    ];

    // Chips de filtros activos: [etiqueta, propiedad]
    $chips = array_filter([
        $search !== '' ? ['Búsqueda: “' . $search . '”', 'search'] : null,
        $selectedTipo !== '' ? ['Tipo: ' . Indumentaria::etiquetaTipo($selectedTipo), 'selectedTipo'] : null,
        $selectedUbicacion !== '' && !$this->restringidaAQuito ? ['Bodega: ' . ($ubicaciones[$selectedUbicacion] ?? '—'), 'selectedUbicacion'] : null,
        $selectedColor !== '' ? ['Color: ' . $selectedColor, 'selectedColor'] : null,
        $selectedTalla !== '' ? ['Talla: ' . $selectedTalla, 'selectedTalla'] : null,
        $stock !== '' ? [IndumentariaIndex::ESTADOS_STOCK[$stock] ?? $stock, 'stock'] : null,
    ]);
@endphp

<div class="space-y-5"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })">

    {{-- ================= ENCABEZADO ================= --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Indumentaria y EPP</h1>
            <p class="text-sm text-gray-500">
                Catálogo de prendas y existencias por bodega.
                @if ($bodegaActual)
                    Mostrando stock de <span class="font-medium text-gray-700">{{ $bodegaActual }}</span>.
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('admin.indumentarias.exportar') }}" title="Una pestaña por bodega, con imágenes"
                class="inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-white px-4 py-2 text-sm font-medium text-emerald-700 shadow-sm transition hover:bg-emerald-50">
                <i class="fas fa-file-excel text-xs"></i> Exportar Excel
            </a>
            @can('create', Indumentaria::class)
                <a href="{{ route('admin.indumentarias.create') }}"
                    class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700">
                    <i class="fas fa-plus text-xs"></i> Nueva indumentaria
                </a>
            @endcan
        </div>
    </div>

    {{-- ================= RESUMEN ================= --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
        <div class="grid grid-cols-2 gap-4 lg:col-span-7">
            @foreach ($kpis as [$titulo, $valor, $icono, $color, $tip])
                <div class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm" @if ($tip) title="{{ $tip }}" @endif>
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl {{ $color }}">
                        <i class="fas {{ $icono }}"></i>
                    </span>
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium uppercase tracking-wide text-gray-500">{{ $titulo }}</p>
                        <p class="text-2xl font-bold tabular-nums text-gray-900">{{ number_format($valor) }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        {{-- Gráfica por tipo: wire:ignore evita que Livewire toque el SVG; se actualiza con el evento 'indumentaria-chart'.
             Clic en una porción = filtrar por ese tipo. --}}
        <div wire:ignore class="flex flex-col rounded-2xl border border-gray-100 bg-white p-4 shadow-sm lg:col-span-5"
            x-data="{
                getChart: null,
                keys: @js($chart['keys']),
                init() {
                    const chart = new ApexCharts(this.$refs.chart, {
                        chart: {
                            type: 'donut', height: 180, fontFamily: 'inherit',
                            animations: { dynamicAnimation: { speed: 250 } },
                            events: { dataPointSelection: (e, ctx, cfg) => {
                                const key = this.keys[cfg.dataPointIndex];
                                if (key !== undefined) $wire.filtrarTipo(key);
                            } },
                        },
                        series: @js($chart['series']),
                        labels: @js($chart['labels']),
                        colors: ['#6366f1', '#0ea5e9', '#f59e0b', '#10b981', '#ec4899', '#8b5cf6', '#14b8a6', '#f97316', '#64748b'],
                        legend: { position: 'right', fontSize: '12px' },
                        dataLabels: { enabled: false },
                        stroke: { width: 1 },
                        plotOptions: { pie: { donut: { size: '62%', labels: { show: true, total: { show: true, label: 'Total', fontSize: '12px',
                            formatter: (w) => w.globals.seriesTotals.reduce((a, b) => a + b, 0).toLocaleString() } } } } },
                        noData: { text: 'Sin stock para mostrar' },
                        tooltip: { y: { formatter: (val) => val.toLocaleString() + ' unidades' } },
                    });
                    chart.render();
                    this.getChart = () => chart;
                },
                update({ keys, labels, series }) {
                    this.keys = keys;
                    this.getChart?.().updateOptions({ labels, series });
                },
                destroy() { this.getChart?.().destroy(); },
            }"
            x-on:indumentaria-chart.window="update($event.detail)">
            <div class="mb-1 flex items-center justify-between">
                <h2 class="text-xs font-semibold uppercase tracking-wide text-gray-500">Stock por tipo</h2>
                <span class="text-[11px] text-gray-400">Clic para filtrar</span>
            </div>
            <div x-ref="chart" class="flex w-full flex-1 items-center justify-center"></div>
        </div>
    </div>

    {{-- ================= FILTROS + TABLA ================= --}}
    <div class="rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="space-y-3 p-4">
            <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="relative md:col-span-5">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400"><i class="fas fa-search text-xs"></i></span>
                    <input wire:model.live.debounce.400ms="search" type="search" aria-label="Buscar indumentaria" autocomplete="off"
                        class="w-full rounded-lg border border-gray-200 bg-gray-50 py-2 pl-9 pr-8 text-sm transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20"
                        placeholder="Buscar por nombre, tipo, color o talla…">
                    <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 flex items-center pr-3 text-indigo-500">
                        <i class="fas fa-circle-notch fa-spin text-xs"></i>
                    </span>
                </div>

                <div class="md:col-span-3">
                    <select wire:model.live="selectedTipo" aria-label="Tipo" class="{{ $selectClass }}">
                        <option value="">Todos los tipos</option>
                        @foreach ($tipos as $tipo)
                            <option value="{{ $tipo }}">{{ Indumentaria::etiquetaTipo($tipo) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    @if ($this->restringidaAQuito)
                        <div class="flex h-full items-center gap-2 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2 text-sm text-gray-600">
                            <i class="fas fa-warehouse text-xs text-gray-400"></i> Bodega: <strong>{{ $bodegaActual ?? 'Quito' }}</strong>
                        </div>
                    @else
                        <select wire:model.live="selectedUbicacion" aria-label="Bodega" class="{{ $selectClass }}">
                            <option value="">Todas las bodegas</option>
                            @foreach ($ubicaciones as $ubId => $ubNombre)
                                <option value="{{ $ubId }}">{{ $ubNombre }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 md:grid-cols-5">
                <select wire:model.live="selectedColor" aria-label="Color" class="{{ $selectClass }}">
                    <option value="">Color: todos</option>
                    @foreach ($colores as $color)
                        <option value="{{ $color }}">{{ $color }}</option>
                    @endforeach
                </select>
                <select wire:model.live="selectedTalla" aria-label="Talla" class="{{ $selectClass }}">
                    <option value="">Talla: todas</option>
                    @foreach ($tallas as $talla)
                        <option value="{{ $talla }}">{{ $talla }}</option>
                    @endforeach
                </select>
                <select wire:model.live="stock" aria-label="Existencias" class="{{ $selectClass }}">
                    <option value="">Existencias: todas</option>
                    @foreach (IndumentariaIndex::ESTADOS_STOCK as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <select wire:model.live="orden" aria-label="Ordenar por" class="{{ $selectClass }}">
                    @foreach (IndumentariaIndex::ORDENES as $valor => $etiqueta)
                        <option value="{{ $valor }}">{{ $etiqueta }}</option>
                    @endforeach
                </select>
                <select wire:model.live="porPagina" aria-label="Filas por página" class="{{ $selectClass }}">
                    @foreach ([10, 25, 50] as $n)
                        <option value="{{ $n }}">{{ $n }} por página</option>
                    @endforeach
                </select>
            </div>

            @if ($hayFiltros)
                <div class="flex flex-wrap items-center gap-2 border-t border-gray-100 pt-3">
                    @foreach ($chips as [$etiqueta, $prop])
                        <button type="button" wire:click="$set('{{ $prop }}', '')"
                            class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100"
                            title="Quitar filtro">
                            {{ $etiqueta }} <i class="fas fa-xmark text-[10px]"></i>
                        </button>
                    @endforeach
                    <button type="button" wire:click="clearFilters"
                        class="ml-auto inline-flex items-center gap-1 text-xs font-medium text-gray-500 transition hover:text-rose-600">
                        <i class="fas fa-filter-circle-xmark"></i> Limpiar filtros
                    </button>
                </div>
            @endif
        </div>

        <div class="relative overflow-x-auto">
            {{-- Indicador de carga --}}
            <div wire:loading.delay.flex
                class="hidden absolute inset-0 z-10 items-start justify-center bg-white/60 pt-16">
                <span class="inline-flex items-center gap-2 rounded-full bg-white px-4 py-2 text-xs font-medium text-indigo-600 shadow">
                    <i class="fas fa-circle-notch fa-spin"></i> Actualizando…
                </span>
            </div>

            <table class="w-full text-left text-sm text-gray-600">
                <thead class="border-y border-gray-100 bg-gray-50/70 text-xs font-semibold uppercase tracking-wide text-gray-500">
                    <tr>
                        <th class="px-4 py-3">Indumentaria</th>
                        <th class="px-4 py-3 text-center">Nuevo</th>
                        <th class="px-4 py-3 text-center">Usado</th>
                        <th class="px-4 py-3 text-center">Total</th>
                        <th class="hidden px-4 py-3 lg:table-cell">Stock por bodega</th>
                        <th class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                    </tr>
                </thead>

                <tbody class="divide-y divide-gray-100">
                    @forelse ($indumentarias as $indumentaria)
                        @php
                            // Une stock nuevo y usado por bodega: [nombre => [nuevo, usado]]
                            $bodegas = [];
                            foreach ($indumentaria->inventarios as $inv) {
                                $bodegas[$inv->ubicacion?->nombre ?? '—'][0] = $inv->stock;
                            }
                            foreach ($indumentaria->inventariosUsados as $inv) {
                                $bodegas[$inv->ubicacion?->nombre ?? '—'][1] = $inv->stock;
                            }
                            $total = $indumentaria->stock_total;
                            $imagen = $indumentaria->image_url;
                        @endphp
                        <tr wire:key="indumentaria-{{ $indumentaria->id }}" class="transition-colors hover:bg-gray-50/60">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-3">
                                    @if ($imagen)
                                        <img src="{{ $imagen }}" alt="{{ $indumentaria->nombre }}" width="48" height="48"
                                            loading="lazy" decoding="async"
                                            class="h-12 w-12 shrink-0 rounded-xl border border-gray-100 object-cover shadow-sm">
                                    @else
                                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-gray-400">
                                            <i class="fas fa-shirt"></i>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="truncate font-medium text-gray-900" title="{{ $indumentaria->nombre }}">{{ $indumentaria->nombre }}</p>
                                        {{-- Tipo, color y talla (solo si existen); clic = filtrar --}}
                                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                            <button type="button" wire:click="filtrarTipo(@js($indumentaria->tipo))" title="Filtrar por este tipo"
                                                class="rounded-md bg-gray-100 px-2 py-0.5 text-[11px] font-medium text-gray-600 transition hover:bg-indigo-50 hover:text-indigo-700">
                                                {{ $indumentaria->tipo_label }}
                                            </button>
                                            @if (filled($indumentaria->color))
                                                <button type="button" wire:click="$set('selectedColor', @js($indumentaria->color))" title="Filtrar por color"
                                                    class="inline-flex items-center gap-1 rounded-md border border-gray-200 px-2 py-0.5 text-[11px] font-medium text-gray-700 transition hover:border-indigo-300 hover:text-indigo-700">
                                                    <i class="fas fa-palette text-[9px] text-gray-400"></i> {{ $indumentaria->color }}
                                                </button>
                                            @endif
                                            @if (filled($indumentaria->talla))
                                                <button type="button" wire:click="$set('selectedTalla', @js($indumentaria->talla))" title="Filtrar por talla"
                                                    class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                                    Talla {{ $indumentaria->talla }}
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex min-w-[2.25rem] justify-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-sky-700">
                                    {{ number_format($indumentaria->stock_nuevo) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <span class="inline-flex min-w-[2.25rem] justify-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold tabular-nums text-amber-700">
                                    {{ number_format($indumentaria->stock_usado) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-center">
                                @if ($total > 0)
                                    <span class="font-bold tabular-nums text-gray-900">{{ number_format($total) }}</span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-rose-50 px-2 py-0.5 text-[11px] font-semibold text-rose-600">
                                        <i class="fas fa-circle-exclamation text-[10px]"></i> Agotado
                                    </span>
                                @endif
                            </td>

                            <td class="hidden px-4 py-3 lg:table-cell">
                                @if ($bodegas)
                                    <ul class="max-w-[240px] space-y-1">
                                        @foreach ($bodegas as $nombre => $s)
                                            <li class="flex items-center justify-between gap-2 rounded-md bg-gray-50 px-2 py-1 text-xs">
                                                <span class="truncate text-gray-700" title="{{ $nombre }}">
                                                    <i class="fas fa-warehouse mr-1 text-[10px] text-gray-400"></i>{{ $nombre }}
                                                </span>
                                                <span class="flex shrink-0 items-center gap-1.5 tabular-nums">
                                                    <span class="font-semibold text-sky-700" title="Nuevo">N {{ $s[0] ?? 0 }}</span>
                                                    @if (($s[1] ?? 0) > 0)
                                                        <span class="font-semibold text-amber-700" title="Usado">U {{ $s[1] }}</span>
                                                    @endif
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <span class="text-xs italic text-gray-400">Sin bodega asignada</span>
                                @endif
                            </td>

                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-0.5">
                                    @can('update', $indumentaria)
                                        <a href="{{ route('admin.indumentarias.edit', $indumentaria) }}" title="Editar"
                                            class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-indigo-600">
                                            <i class="fas fa-pen text-xs"></i>
                                        </a>
                                    @endcan
                                    @can('delete', $indumentaria)
                                        <button type="button" title="Eliminar"
                                            wire:loading.attr="disabled" wire:target="destroy({{ $indumentaria->id }})"
                                            x-on:click="Swal.fire({
                                                title: '¿Eliminar indumentaria?',
                                                html: @js('<b>' . e($indumentaria->nombre) . '</b><br><small>Solo se permite si no tiene ingresos, entregas, devoluciones ni traslados registrados.</small>'),
                                                icon: 'warning',
                                                showCancelButton: true,
                                                confirmButtonText: 'Sí, eliminar',
                                                cancelButtonText: 'Cancelar',
                                                confirmButtonColor: '#e11d48',
                                                reverseButtons: true,
                                            }).then((r) => { if (r.isConfirmed) $wire.destroy({{ $indumentaria->id }}) })"
                                            class="rounded-lg p-2 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600 disabled:opacity-40">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-14 text-center">
                                <div class="flex flex-col items-center text-gray-400">
                                    <i class="fas fa-box-open mb-3 text-3xl"></i>
                                    @if ($hayFiltros)
                                        <p class="text-sm">No hay indumentarias que coincidan con los filtros.</p>
                                        <button type="button" wire:click="clearFilters" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">
                                            Limpiar filtros
                                        </button>
                                    @else
                                        <p class="text-sm">Aún no hay indumentarias registradas.</p>
                                        @can('create', Indumentaria::class)
                                            <a href="{{ route('admin.indumentarias.create') }}" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">
                                                Registrar la primera
                                            </a>
                                        @endcan
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($indumentarias->hasPages())
            <div class="rounded-b-2xl border-t border-gray-100 bg-gray-50/50 px-4 py-3">
                {{ $indumentarias->links() }}
            </div>
        @endif
    </div>
</div>
