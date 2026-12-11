<div>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <div>
            <h4 class="text-sm font-bold text-slate-900">Evolución {{ $anio->anio }}</h4>
            <p class="text-xs text-slate-500">
                Valores por periodo frente a la meta ·
                {{ match ($datos['sentido']) { 'descendente' => '↓ menor es mejor', 'mantenimiento' => '◎ igualar la meta', default => '↑ mayor es mejor' } }}
            </p>
        </div>
        <div class="flex items-center gap-3 text-[11px] text-slate-500">
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>En meta</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-amber-500"></span>Riesgo</span>
            <span class="flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-500"></span>Crítico</span>
        </div>
    </div>

    <div class="h-72" wire:ignore>
        <canvas id="grafica-indicador-{{ $anio->id }}"></canvas>
    </div>
</div>

@assets
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
@endassets

@script
    <script>
        const anioId = @js($anio->id);
        const COLOR = { meta: '#10b981', riesgo: '#f59e0b', critico: '#f43f5e', sin_dato: '#94a3b8', linea: '#4f46e5' };
        const fmt = (v) => v === null || v === undefined ? '—' : Number(v).toLocaleString('es-EC', { maximumFractionDigits: 2 });
        let chart = null;

        const config = (d) => ({
            type: 'line',
            data: {
                labels: d.labels,
                datasets: [
                    {
                        label: 'Valor',
                        data: d.valores,
                        borderColor: COLOR.linea,
                        backgroundColor: COLOR.linea + '1a',
                        fill: true,
                        tension: 0.3,
                        borderWidth: 2.5,
                        spanGaps: true,
                        pointRadius: d.labels.length > 1 ? 5 : 8,
                        pointHoverRadius: 7,
                        pointBorderColor: '#fff',
                        pointBorderWidth: 2,
                        pointBackgroundColor: d.estados.map((e) => COLOR[e] ?? COLOR.sin_dato),
                    },
                    ...(d.meta !== null ? [{
                        label: `Meta (${fmt(d.meta)})`,
                        data: d.labels.map(() => d.meta),
                        borderColor: COLOR.critico,
                        borderDash: [6, 4],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: false,
                    }] : []),
                    ...(d.promedio !== null ? [{
                        label: `Promedio (${fmt(d.promedio)})`,
                        data: d.labels.map(() => d.promedio),
                        borderColor: '#94a3b8',
                        borderDash: [2, 3],
                        borderWidth: 1.5,
                        pointRadius: 0,
                        fill: false,
                    }] : []),
                ],
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { position: 'bottom', labels: { usePointStyle: true, boxWidth: 8, boxHeight: 8, padding: 14, font: { size: 11 } } },
                    tooltip: {
                        backgroundColor: '#0f172a', padding: 10, cornerRadius: 8,
                        callbacks: { label: (i) => ` ${i.dataset.label.split(' (')[0]}: ${fmt(i.raw)}` },
                    },
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#64748b' } },
                    y: { border: { display: false }, grid: { color: '#f1f5f9' }, ticks: { color: '#64748b' } },
                },
            },
        });

        const pintar = (d) => {
            const el = document.getElementById(`grafica-indicador-${anioId}`);
            if (!el || typeof Chart === 'undefined') return;
            if (chart && chart.canvas !== el) { chart.destroy(); chart = null; }
            if (!chart) {
                Chart.getChart(el)?.destroy();
                chart = new Chart(el, config(d));
                return;
            }
            const c = config(d);
            chart.data = c.data;
            chart.update();
        };

        pintar(@js($datos));

        $wire.on(`grafica-indicador-${anioId}`, (e) => pintar(e?.datos ?? (Array.isArray(e) ? e[0]?.datos : e)));
    </script>
@endscript
