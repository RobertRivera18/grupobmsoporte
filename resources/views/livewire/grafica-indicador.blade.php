@php
    $canvasId = 'graficaIndicador_' . $anio->id;
@endphp

<div>
    <h3 class="text-xl font-bold text-gray-800 mb-4">
        📊 Gráfica Indicador {{ $frecuencia }}
    </h3>

    <div wire:ignore
         x-data="graficaLivewire(@js($labels), @js($valores), @js($metaBase), @js($canvasId), @js($anio->id))">
        <canvas id="{{ $canvasId }}"></canvas>
    </div>

    <script>
        function graficaLivewire(labels, valores, meta, canvasId, anioId) {
            let off = null;
            return {
                init() {
                    const ctx = document.getElementById(canvasId);
                    if (!ctx) return;

                    Chart.getChart(ctx)?.destroy();
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: labels,
                            datasets: [
                                { label: 'Valores', data: valores, borderWidth: 3, tension: 0.4, spanGaps: true, pointRadius: 4 },
                                { label: 'Meta', data: labels.map(() => meta), borderWidth: 2, borderDash: [6, 6], pointRadius: 0 }
                            ]
                        }
                    });

                    off = Livewire.on('grafica-datos', (payload) => {
                        const d = Array.isArray(payload) ? payload[0] : payload;
                        console.log('grafica-datos recibido', d);

                        if (!d || d.anioId != anioId) return;

                        const chart = Chart.getChart(canvasId);
                        if (!chart) return;

                        chart.data.labels = d.labels;
                        chart.data.datasets[0].data = d.valores;
                        chart.data.datasets[1].data = d.labels.map(() => d.meta);
                        chart.update();
                    });
                },

                destroy() {
                    if (typeof off === 'function') off();
                }
            }
        }
    </script>
</div>