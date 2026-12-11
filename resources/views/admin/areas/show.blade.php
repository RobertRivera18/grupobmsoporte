<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Áreas', 'url' => route('admin.areas.index')],
    ['name' => $area->nombre],
]">

    <div class="mx-auto max-w-7xl space-y-6">
        <header class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
            <div class="flex items-center gap-4">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-500 to-sky-500 text-lg text-white shadow-sm">
                    <i class="fas fa-building"></i>
                </span>
                <div class="min-w-0">
                    <p class="text-[11px] font-semibold uppercase tracking-wide text-indigo-600">Área / Departamento</p>
                    <h1 class="truncate text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">{{ $area->nombre }}</h1>
                    <p class="mt-0.5 text-sm text-slate-500">
                        <i class="fas fa-user-tie mr-1 text-slate-400"></i>
                        {{ $area->responsable?->name ?? 'Sin responsable asignado' }}
                        · {{ $area->indicadores_count }} indicador(es)
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @can('Acceso al Dashboard')
                    <a href="{{ route('admin.dashboard.ejecutivo', ['area' => $area->id]) }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                        <i class="fas fa-chart-line text-sky-500"></i> Ver en dashboard
                    </a>
                @endcan
                @can('update', $area)
                    <a href="{{ route('admin.areas.edit', $area) }}"
                        class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-sm transition hover:bg-slate-50">
                        <i class="fas fa-pen text-amber-500"></i> Editar área
                    </a>
                @endcan
            </div>
        </header>

        @livewire('indicadores-index', ['area' => $area])
    </div>
</x-admin-layout>
