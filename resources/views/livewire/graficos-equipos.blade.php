<div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm h-full flex flex-col">
    <div class="flex items-center justify-between pb-4 mb-2 border-b border-gray-100">
        <div>
            <h4 class="text-base font-bold text-gray-900">Distribución por Tipo de Equipo</h4>
            <p class="text-xs text-gray-500 mt-0.5">Proporción general de inventario registrado</p>
        </div>
        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 text-sm">
            <i class="fas fa-chart-pie"></i>
        </div>
    </div>

    <div class="relative w-full max-w-xs flex-1 min-h-[280px] mx-auto py-2" wire:ignore>
        <canvas></canvas>
    </div>
</div>

@script
<script>
    const DC = window.DashboardCharts;
    const labels = @json($labels);
    const values = DC?.toNumberArray(@json($values)) ?? [];
    const total = DC?.sum(values) ?? 0;

    DC?.mountIn($wire, () => ({
        type: 'doughnut',
        data: {
            labels,
            datasets: [{
                data: values,
                backgroundColor: [
                    '#4F46E5', '#0284C7', '#059669', '#D97706',
                    '#DB2777', '#7C3AED', '#0D9488',
                ],
                borderWidth: 2,
                borderColor: '#FFFFFF',
                hoverOffset: 6,
            }],
        },
        options: {
            cutout: '70%',
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: {
                        color: '#4B5563',
                        padding: 14,
                        font: { weight: '500' },
                        usePointStyle: true,
                        pointStyle: 'circle',
                    },
                },
                tooltip: {
                    callbacks: {
                        label: (item) => {
                            const val = Number(item.raw) || 0;
                            return `${item.label}: ${val} unid. (${DC.pct(val, total)}%)`;
                        },
                    },
                },
            },
        },
    }));
</script>
@endscript
