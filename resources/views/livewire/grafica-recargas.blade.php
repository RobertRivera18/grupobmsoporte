<div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between pb-4 mb-3 border-b border-gray-100">
        <div>
            <h4 class="text-base font-bold text-gray-900">Recargas Mensuales</h4>
            <p class="text-xs text-gray-500 mt-0.5">Totales de recarga de los últimos 6 reportes</p>
        </div>
        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 text-sm">
            <i class="fas fa-chart-line"></i>
        </div>
    </div>

    <div class="relative h-64" wire:ignore>
        <canvas></canvas>
    </div>
</div>

@script
<script>
    const labels = @json($labels);
    const values = window.DashboardCharts?.toNumberArray(@json($totales)) ?? [];
    const money = (v, decimals = 0) => '$' + Number(v).toLocaleString('es-EC', { minimumFractionDigits: decimals });

    window.DashboardCharts?.mountIn($wire, (ctx) => {
        const gradient = ctx.createLinearGradient(0, 0, 0, 256);
        gradient.addColorStop(0, 'rgba(79, 70, 229, 0.30)');
        gradient.addColorStop(1, 'rgba(79, 70, 229, 0.02)');

        return {
            type: 'line',
            data: {
                labels,
                datasets: [{
                    label: 'Total de Recargas',
                    data: values,
                    fill: true,
                    backgroundColor: gradient,
                    borderColor: '#4F46E5',
                    borderWidth: 2.5,
                    tension: 0.4,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: '#4F46E5',
                    pointBorderColor: '#FFFFFF',
                    pointBorderWidth: 2,
                }],
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: (items) => 'Mes: ' + items[0].label,
                            label: (item) => money(item.raw, 2),
                        },
                    },
                },
                scales: {
                    x: { grid: { display: false } },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#F3F4F6' },
                        ticks: { callback: (v) => money(v) },
                    },
                },
            },
        };
    });
</script>
@endscript
