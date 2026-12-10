<div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between pb-4 border-b border-gray-100 gap-3">
        <div class="flex items-center gap-3">
            <div class="flex items-center justify-center w-10 h-10 rounded-xl bg-indigo-50 border border-indigo-100 text-indigo-600 shrink-0">
                <i class="fas fa-ticket text-base"></i>
            </div>
            <div>
                <h3 class="text-base font-bold text-gray-900">Estado de tus Tickets</h3>
                <p class="text-xs text-gray-500 mt-0.5">Resumen de casos abiertos vs. cerrados asignados a tu cuenta</p>
            </div>
        </div>
    </div>

    {{-- KPIs renderizados en servidor (antes se rellenaban por JS y mostraban 0 al cargar) --}}
    @php
        $kpis = [
            ['label' => 'Tickets Abiertos', 'value' => $abiertos, 'icon' => 'fa-clock',        'box' => 'border-amber-100 bg-amber-50/50',     'text' => 'text-amber-700',   'iconBox' => 'bg-amber-100/80 text-amber-700'],
            ['label' => 'Tickets Cerrados', 'value' => $cerrados, 'icon' => 'fa-check',        'box' => 'border-emerald-100 bg-emerald-50/50', 'text' => 'text-emerald-700', 'iconBox' => 'bg-emerald-100/80 text-emerald-700'],
            ['label' => 'Total Asignados',  'value' => $total,    'icon' => 'fa-chart-simple', 'box' => 'border-indigo-100 bg-indigo-50/40',   'text' => 'text-indigo-600',  'iconBox' => 'bg-indigo-100/80 text-indigo-600'],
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

    <div class="relative w-full h-72 pt-2" wire:ignore>
        <canvas></canvas>
    </div>
</div>

@script
<script>
    const DC = window.DashboardCharts;
    const values = [@json($abiertos), @json($cerrados)];
    const total = @json($total);

    DC?.mountIn($wire, () => ({
        type: 'bar',
        data: {
            labels: ['Abiertos', 'Cerrados'],
            datasets: [{
                label: 'Tickets',
                data: values,
                backgroundColor: ['rgba(245, 158, 11, 0.88)', 'rgba(16, 185, 129, 0.88)'],
                borderColor: ['#D97706', '#059669'],
                borderWidth: 1,
                borderRadius: { topLeft: 8, topRight: 8 },
                borderSkipped: 'bottom',
                maxBarThickness: 44,
            }],
        },
        options: {
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (item) => {
                            const val = Number(item.parsed.y) || 0;
                            return `Total: ${val} (${DC.pct(val, total)}%)`;
                        },
                    },
                },
            },
            scales: {
                x: {
                    border: { display: false },
                    grid: { display: false },
                    ticks: { color: '#374151', font: { size: 12, weight: '500' } },
                },
                y: {
                    beginAtZero: true,
                    border: { display: false },
                    grid: { color: '#F3F4F6' },
                    ticks: { stepSize: 1, precision: 0 },
                },
            },
        },
    }));
</script>
@endscript
