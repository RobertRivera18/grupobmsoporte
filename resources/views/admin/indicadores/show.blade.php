<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Areas', 'url' => route('admin.areas.index')],
    ['name' => $indicador->area->nombre, 'url' => route('admin.areas.show', $indicador->area)],
    ['name' => 'Indicadores'],
    ['name' => $indicador->nombre],
]">

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                
                <div class="space-y-2 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold text-indigo-700 bg-indigo-50 border border-indigo-100">
                            <i class="fas fa-chart-line text-indigo-500"></i> Indicador de Gestión
                        </span>
                        
                        @if($indicador->sentido)
                            @php
                                $esAscendente = Str::contains(strtolower($indicador->sentido), ['asc', 'mayor', 'incremento']);
                            @endphp
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold {{ $esAscendente ? 'bg-emerald-50 text-emerald-700 border border-emerald-200/60' : 'bg-amber-50 text-amber-700 border border-amber-200/60' }}">
                                <i class="fas {{ $esAscendente ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }}"></i>
                                {{ $indicador->sentido }}
                            </span>
                        @endif
                    </div>

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight leading-tight">
                        {{ $indicador->nombre }}
                    </h1>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('admin.areas.show', $indicador->area) }}"
                       class="inline-flex items-center justify-center px-4 py-2.5 rounded-xl border border-slate-200 text-slate-700 bg-white hover:bg-slate-50 font-medium text-sm transition-all shadow-xs gap-2">
                        <i class="fas fa-arrow-left text-slate-400 text-xs"></i>
                        <span>Volver a Área</span>
                    </a>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-4 border-t border-slate-100">
                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/60 flex items-center gap-3">
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/80 text-indigo-600 shadow-xs">
                        <i class="fas fa-sitemap text-base"></i>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Área Responsable</span>
                        <span class="text-sm font-bold text-slate-800">{{ $indicador->area->nombre }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/60 flex items-center gap-3">
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/80 text-emerald-600 shadow-xs">
                        <i class="fas fa-arrows-rotate text-base"></i>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Frecuencia de Medición</span>
                        <span class="text-sm font-bold text-slate-800">{{ $indicador->frecuencia->nombre ?? 'Sin especificar' }}</span>
                    </div>
                </div>

                <div class="p-4 rounded-xl bg-slate-50/80 border border-slate-200/60 flex items-center gap-3">
                    <div class="p-2.5 bg-white rounded-lg border border-slate-200/80 text-sky-600 shadow-xs">
                        <i class="fas fa-bullseye text-base"></i>
                    </div>
                    <div>
                        <span class="text-xs font-medium text-slate-400 uppercase tracking-wider block">Orientación de la Meta</span>
                        <span class="text-sm font-bold text-slate-800">{{ $indicador->sentido ?? 'No definido' }}</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm space-y-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                <h2 class="text-base font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-file-signature text-indigo-500"></i> Ficha Metodológica y Formulación
                </h2>
                <span class="text-xs font-medium text-slate-400 bg-slate-100 px-2.5 py-1 rounded-md">
                    Especificación Técnica
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-calculator text-slate-400"></i> Fórmula / Algoritmo de Cálculo
                    </label>
                    <div class="p-4 rounded-xl bg-slate-900 text-slate-100 font-mono text-xs sm:text-sm leading-relaxed shadow-inner border border-slate-800 flex items-start gap-3 min-h-[100px]">
                        <span class="text-indigo-400 font-bold select-none">&gt;_</span>
                        <div class="whitespace-pre-wrap">{{ $indicador->forma_calculo }}</div>
                    </div>
                </div>

              
                <div class="space-y-2">
                    <label class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                        <i class="fas fa-circle-info text-slate-400"></i> Consideraciones para el Registro
                    </label>
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-200/70 text-slate-600 text-xs sm:text-sm leading-relaxed space-y-2 min-h-[100px]">
                        <p>
                            Los valores deben ser ingresados respetando la periodicidad 
                            <strong class="text-slate-800">{{ strtolower($indicador->frecuencia->nombre ?? 'programada') }}</strong>.
                        </p>
                        <ul class="list-disc list-inside space-y-1 text-slate-500 pt-1 border-t border-slate-200/60">
                            <li>Asegúrese de cargar las variables de origen completas.</li>
                            <li>Los resultados se reflejarán automáticamente en el módulo de seguimiento.</li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>

      
        <div class="bg-white rounded-2xl border border-slate-200/80 p-6 sm:p-8 shadow-sm">
            <div class="mb-6 pb-4 border-b border-slate-100">
                <h2 class="text-lg font-bold text-slate-900 flex items-center gap-2">
                    <i class="fas fa-history text-slate-400"></i> Seguimiento de Registros
                </h2>
                <p class="text-sm text-slate-500">Historial y evolución periódica de los valores cargados para este indicador.</p>
            </div>

            <div>
                @livewire('seguimiento-indicadores', ['indicador' => $indicador])
            </div>
        </div>

    </div>

</x-admin-layout>