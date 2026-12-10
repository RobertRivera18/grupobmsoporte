<div class="space-y-6">
    {{-- KPIs + Acciones Rápidas --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <i class="fas fa-users-gear text-base"></i>
                </div>
                <span class="inline-flex items-center gap-1 rounded-lg bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700 border border-emerald-200/60">
                    <i class="fas fa-arrow-up text-[10px]"></i> 11.01%
                </span>
            </div>
            <div class="mt-4">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Guayaquil</span>
                <h4 class="text-2xl font-bold text-gray-900 mt-0.5 tabular-nums">{{ number_format($cuadrillasgye) }}</h4>
                <p class="text-xs text-gray-500 mt-0.5">Cuadrillas operativas Claro</p>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm transition hover:shadow-md">
            <div class="flex items-center justify-between">
                <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <i class="fas fa-users-gear text-base"></i>
                </div>
                <span class="inline-flex items-center gap-1 rounded-lg bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-700 border border-rose-200/60">
                    <i class="fas fa-arrow-down text-[10px]"></i> 9.05%
                </span>
            </div>
            <div class="mt-4">
                <span class="text-xs font-semibold text-gray-500 uppercase tracking-wider">Quito</span>
                <h4 class="text-2xl font-bold text-gray-900 mt-0.5 tabular-nums">{{ number_format($cuadrillasuio) }}</h4>
                <p class="text-xs text-gray-500 mt-0.5">Cuadrillas operativas Claro</p>
            </div>
        </div>

        <div class="rounded-2xl border border-gray-200/80 bg-white p-5 shadow-sm flex flex-col justify-center">
            <h4 class="text-xs font-bold uppercase tracking-wider text-gray-500 mb-3">
                Acciones Rápidas
            </h4>
            <div class="grid grid-cols-1 gap-2.5">
                <a href="{{ route('admin.cuadrillas.create') }}"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold rounded-xl transition shadow-sm">
                    <i class="fas fa-plus text-xs"></i>
                    <span>Crear Cuadrilla</span>
                </a>

                <a href="{{ route('admin.credenciales.index') }}"
                   class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-gray-50 hover:bg-indigo-50 text-gray-700 hover:text-indigo-600 border border-gray-200/80 hover:border-indigo-200 text-xs font-semibold rounded-xl transition">
                    <i class="fas fa-id-card text-xs"></i>
                    <span>Credenciales Corporativas</span>
                </a>
            </div>
        </div>
    </div>

    {{-- Gráfico de Recargas --}}
    <livewire:grafica-recargas />

    {{-- Últimas Cuadrillas --}}
    <div class="rounded-2xl border border-gray-200/80 bg-white p-6 shadow-sm">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-gray-100">
            <div>
                <h4 class="text-base font-bold text-gray-900">Últimas Cuadrillas</h4>
                <p class="text-xs text-gray-500 mt-0.5">Resumen de asignaciones y estados recientes</p>
            </div>
            <div class="w-9 h-9 flex items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 text-sm">
                <i class="fas fa-users-cog"></i>
            </div>
        </div>

        <div class="hidden md:block overflow-x-auto">
            <table class="w-full text-xs text-left text-gray-600">
                <thead class="bg-gray-50 text-gray-500 uppercase text-[10px] font-bold tracking-wider">
                    <tr>
                        <th class="px-4 py-3 rounded-l-lg">Nombre</th>
                        <th class="px-4 py-3">Ciudad</th>
                        <th class="px-4 py-3 rounded-r-lg">Estado</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($cuadrillas as $cuadrilla)
                        @php
                            $isGye = (int) ($cuadrilla->cua_ciudad ?? 0) === 1;
                            $isActive = (int) ($cuadrilla->estado ?? 0) === 1;
                        @endphp
                        <tr class="hover:bg-indigo-50/30 transition">
                            <td class="px-4 py-3 font-semibold text-gray-800">{{ $cuadrilla->cua_nombre }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium {{ $isGye ? 'bg-indigo-50 text-indigo-700' : 'bg-sky-50 text-sky-700' }}">
                                    <i class="fas fa-location-dot text-[9px]"></i>
                                    {{ $isGye ? 'Guayaquil' : 'Quito' }}
                                </span>
                            </td>
                            <td class="px-4 py-3">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-medium {{ $isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    <span class="w-1.5 h-1.5 rounded-full {{ $isActive ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                    {{ $isActive ? 'Activa' : 'Inactiva' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="px-4 py-6 text-center text-gray-400">No hay cuadrillas registradas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="md:hidden space-y-3">
            @forelse ($cuadrillas as $cuadrilla)
                @php
                    $isGye = (int) ($cuadrilla->cua_ciudad ?? 0) === 1;
                    $isActive = (int) ($cuadrilla->estado ?? 0) === 1;
                @endphp
                <div class="p-3.5 bg-gray-50/80 border border-gray-100 rounded-xl space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-bold text-gray-800">{{ $cuadrilla->cua_nombre }}</span>
                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-medium {{ $isActive ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                            {{ $isActive ? 'Activa' : 'Inactiva' }}
                        </span>
                    </div>
                    <div class="flex items-center justify-between text-[11px] text-gray-500 pt-1">
                        <span>Sede de operación:</span>
                        <span class="font-semibold text-indigo-600">{{ $isGye ? 'Guayaquil' : 'Quito' }}</span>
                    </div>
                </div>
            @empty
                <div class="p-4 text-center text-xs text-gray-400">No hay cuadrillas registradas.</div>
            @endforelse
        </div>
    </div>
</div>