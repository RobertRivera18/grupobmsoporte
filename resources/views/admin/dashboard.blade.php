@php
    $authUser = Auth::user();
    $roleLabel = $authUser?->getRoleNames()?->first() ?? 'Usuario';
    $isAdminUser = $authUser?->hasRole('Admin') ?? false;
@endphp

<x-admin-layout :breadcrumbs="[['name' => 'Dashboard', 'url' => route('admin.dashboard')]]" title="Dashboard Directivo">

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">

        <div class="lg:col-span-2 bg-white border border-gray-200/80 rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row items-center sm:items-start gap-4">
            <div class="relative shrink-0">
                <img class="w-16 h-16 rounded-2xl object-cover ring-4 ring-indigo-500/10 shadow-sm"
                     src="{{ $authUser?->profile_photo_url }}"
                     alt="{{ $authUser?->name ?? 'Usuario' }}">
                <span class="absolute bottom-0 right-0 w-4 h-4 bg-emerald-500 border-2 border-white rounded-full"
                      title="Conectado"></span>
            </div>

            <div class="flex-1 text-center sm:text-left w-full">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900 tracking-tight">
                            ¡Bienvenido de nuevo, {{ $authUser?->name ?? 'Usuario' }}!
                        </h2>
                        <p class="text-xs text-gray-500 mt-0.5">
                            Panel general de operaciones e indicadores del sistema.
                        </p>
                    </div>

                    <span class="inline-flex items-center justify-center px-3 py-1 text-xs font-semibold rounded-lg bg-indigo-50 text-indigo-600 border border-indigo-200/70 self-center sm:self-start">
                        <i class="fas fa-shield-halved text-[10px] me-1.5"></i>
                        {{ $roleLabel }}
                    </span>
                </div>

                <div class="mt-4 pt-3 border-t border-gray-100 flex items-center justify-between">
                    <span class="inline-flex items-center gap-1.5 text-xs text-gray-500">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        Sesión activa
                    </span>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center text-xs font-medium text-rose-600 hover:text-rose-700 transition-colors gap-1.5 cursor-pointer">
                            <i class="fas fa-right-from-bracket text-[11px]"></i>
                            Cerrar sesión
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="bg-white border border-gray-200/80 rounded-2xl p-5 shadow-sm flex items-center justify-center text-center relative overflow-hidden">
            <div class="absolute -right-6 -bottom-6 w-24 h-24 bg-indigo-500/5 rounded-full blur-xl"></div>

            <div class="flex flex-col items-center relative z-10">
                <img src="{{ asset('img/grupobm.png') }}"
                     class="h-14 w-auto object-contain mb-2 drop-shadow-sm"
                     alt="GrupoBM Logo" />
                <h3 class="text-sm font-bold text-gray-800 tracking-wider uppercase">GrupoBM</h3>
                <span class="text-[11px] text-gray-500">Gestión Integral Soporte TI</span>
            </div>
        </div>
    </div>

    @if ($isAdminUser)
        <div class="space-y-8">
            <livewire:total-resource lazy />

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <livewire:admin-tickets-chart lazy />
                <livewire:graficos-equipos lazy />
            </div>

            <livewire:grafica-equipos-disponibles lazy />
        </div>
    @else
        <livewire:tickets-users lazy />
    @endif

    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script>
            (() => {
                if (typeof Chart !== 'undefined') {
                    // Estilo compartido por todos los gráficos del dashboard
                    Chart.defaults.maintainAspectRatio = false;
                    Chart.defaults.font.size = 11;
                    Chart.defaults.color = '#6B7280';
                    Object.assign(Chart.defaults.plugins.tooltip, {
                        backgroundColor: '#111827',
                        titleColor: '#F9FAFB',
                        bodyColor: '#E5E7EB',
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                    });
                }

                window.DashboardCharts = window.DashboardCharts || {
                    toNumberArray(arr) {
                        if (!Array.isArray(arr)) return [];
                        return arr.map((item) => {
                            const n = Number(item);
                            return Number.isFinite(n) ? n : 0;
                        });
                    },
                    sum(arr) {
                        return arr.reduce((a, b) => a + b, 0);
                    },
                    pct(value, total) {
                        return total > 0 ? ((value / total) * 100).toFixed(1) : '0.0';
                    },
                    mount(canvas, configBuilder) {
                        const el = typeof canvas === 'string' ? document.getElementById(canvas) : canvas;
                        if (!el || typeof Chart === 'undefined') return null;

                        Chart.getChart(el)?.destroy();

                        const ctx = el.getContext('2d');
                        return new Chart(ctx, configBuilder(ctx, el));
                    },
                    
                    mountIn($wire, configBuilder) {
                        setTimeout(() => this.mount($wire.$el?.querySelector('canvas'), configBuilder), 0);
                    },
                };
            })();
        </script>
    @endpush

</x-admin-layout>