<div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm h-full flex flex-col">
    <div class="flex items-center justify-between pb-4 mb-3 border-b border-gray-100">
        <div>
            <h4 class="text-base font-bold text-gray-900">Tickets por Administrador</h4>
            <p class="text-xs text-gray-500 mt-0.5">Carga de trabajo y solicitudes asignadas</p>
        </div>
        <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 text-sm">
            <i class="fas fa-chart-column"></i>
        </div>
    </div>

    <div class="relative w-full flex-1 min-h-[280px] pt-2" wire:ignore>
        <canvas></canvas>
    </div>
</div>

@script
<script>
    const labels = @json($chartData['labels']);
    const values = window.DashboardCharts?.toNumberArray(@json($chartData['data'])) ?? [];

    window.DashboardCharts?.mountIn($wire, (ctx) => {
        const gradient = ctx.createLinearGradient(0, 0, 0, 280);
        gradient.addColorStop(0, 'rgba(79, 70, 229, 0.88)');
        gradient.addColorStop(1, 'rgba(99, 102, 241, 0.22)');

        return {
            type: 'bar',
            data: {
                labels,
                datasets: [{
                    label: 'Cantidad de Tickets',
                    data: values,
                    backgroundColor: gradient,
                    borderColor: '#4F46E5',
                    borderWidth: 1.5,
                    borderRadius: { topLeft: 8, topRight: 8 },
                    borderSkipped: 'bottom',
                    maxBarThickness: 36,
                }],
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: { label: (item) => `Tickets asignados: ${item.raw}` },
                    },
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#4B5563', font: { weight: '500' } },
                    },
                    y: {
                        beginAtZero: true,
                        border: { display: false },
                        grid: { color: '#F3F4F6' },
                        ticks: { stepSize: 1, precision: 0 },
                    },
                },
            },
        };
    });
</script>
@endscript
