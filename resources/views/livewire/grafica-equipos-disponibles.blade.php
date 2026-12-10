<div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-5 border-b border-gray-100 gap-4">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 shrink-0">
                <i class="fas fa-microchip text-base"></i>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">Equipos Asignados vs. Libres</h3>
                <p class="text-xs text-gray-500 mt-0.5">Distribución y estado de inventario por categoría</p>
            </div>
        </div>

        <div class="inline-flex items-center gap-2.5 px-3 py-1.5 rounded-xl bg-gray-50 border border-gray-200/70 text-xs font-medium text-gray-600 self-start sm:self-auto">
            <span class="inline-flex items-center gap-1.5 text-rose-600 font-semibold">
                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                ← Libres
            </span>
            <span class="text-gray-300">|</span>
            <span class="inline-flex items-center gap-1.5 text-indigo-600 font-semibold">
                Asignados →
                <span class="w-2 h-2 rounded-full bg-indigo-500"></span>
            </span>
        </div>
    </div>

    @php
        $kpis = [
            ['label' => 'Total Libres',    'value' => $totalLibres,                  'icon' => 'fa-box-open',    'box' => 'border-rose-100 bg-rose-50/50',     'text' => 'text-rose-600',   'iconBox' => 'bg-rose-100/80 text-rose-600'],
            ['label' => 'Total Asignados', 'value' => $totalAsignados,               'icon' => 'fa-user-check',  'box' => 'border-indigo-100 bg-indigo-50/50', 'text' => 'text-indigo-600', 'iconBox' => 'bg-indigo-100/80 text-indigo-600'],
            ['label' => 'Total General',   'value' => $totalLibres + $totalAsignados, 'icon' => 'fa-layer-group', 'box' => 'border-gray-200/80 bg-gray-50/70',  'text' => 'text-gray-600',   'iconBox' => 'bg-gray-200/70 text-gray-700'],
        ];
    @endphp

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5 my-5">
        @foreach ($kpis as $kpi)
            <div class="rounded-xl border {{ $kpi['box'] }} p-3.5 flex items-center justify-between">
                <div>
                    <span class="text-xs font-semibold {{ $kpi['text'] }} block mb-0.5">{{ $kpi['label'] }}</span>
                    <span class="text-2xl font-bold text-gray-900 tracking-tight tabular-nums">{{ number_format($kpi['value']) }}</span>
                </div>
                <div class="w-9 h-9 rounded-lg {{ $kpi['iconBox'] }} flex items-center justify-center">
                    <i class="fas {{ $kpi['icon'] }} text-sm"></i>
                </div>
            </div>
        @endforeach
    </div>

    <div class="relative w-full h-[400px] pt-1" wire:ignore>
        <canvas></canvas>
    </div>

    <div class="mt-4 rounded-xl border border-indigo-100 bg-indigo-50/40 p-3 flex items-start gap-2.5 text-xs text-gray-700">
        <i class="fas fa-circle-info text-indigo-600 mt-0.5 shrink-0"></i>
        <span>
            <strong class="text-gray-900">Gráfico divergente:</strong> las unidades <strong>libres</strong> se proyectan hacia la izquierda y las <strong>asignadas</strong> hacia la derecha por categoría.
        </span>
    </div>
</div>

@script
<script>
    const DC = window.DashboardCharts;
    const labels = @json($labels);
    const libres = DC?.toNumberArray(@json($libres)) ?? [];
    const asignados = DC?.toNumberArray(@json($asignados)) ?? [];
    const total = @json($totalLibres + $totalAsignados);

    DC?.mountIn($wire, () => ({
        type: 'bar',
        data: {
            labels,
            datasets: [
                {
                    label: 'Libres',
                    data: libres.map((v) => -Math.abs(v)),
                    backgroundColor: 'rgba(225, 29, 72, 0.85)',
                    borderColor: '#E11D48',
                    borderWidth: 1,
                    borderRadius: { topLeft: 6, bottomLeft: 6 },
                    maxBarThickness: 26,
                },
                {
                    label: 'Asignados',
                    data: asignados,
                    backgroundColor: 'rgba(79, 70, 229, 0.88)',
                    borderColor: '#4F46E5',
                    borderWidth: 1,
                    borderRadius: { topRight: 6, bottomRight: 6 },
                    maxBarThickness: 26,
                },
            ],
        },
        options: {
            indexAxis: 'y',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        title: (items) => items[0].label,
                        label: (item) => {
                            const val = Math.abs(Number(item.parsed.x) || 0);
                            return `${item.dataset.label}: ${val} unidades (${DC.pct(val, total)}%)`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#F3F4F6' },
                    ticks: { callback: (v) => Math.abs(Number(v)) },
                },
                y: {
                    border: { display: false },
                    grid: { display: false },
                    ticks: { color: '#374151', font: { weight: '500' }, padding: 8 },
                },
            },
        },
    }));
</script>
@endscript
