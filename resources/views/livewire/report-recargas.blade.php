<div class="space-y-5">
    {{-- Resumen --}}
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="p-4 bg-white rounded-xl border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                <i class="fas fa-file-invoice"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Reportes generados</p>
                <p class="text-2xl font-bold text-gray-900">{{ number_format($resumen['reportes']) }}</p>
            </div>
        </div>

        <div class="p-4 bg-white rounded-xl border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <i class="fas fa-sack-dollar"></i>
            </div>
            <div>
                <p class="text-xs font-medium text-gray-500">Monto acumulado</p>
                <p class="text-2xl font-bold text-gray-900">${{ number_format($resumen['monto'], 2) }}</p>
            </div>
        </div>

        <div class="p-4 bg-white rounded-xl border border-gray-100 shadow-sm flex items-center gap-4">
            <div class="w-11 h-11 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center">
                <i class="fas fa-calendar-check"></i>
            </div>
            <div class="min-w-0">
                <p class="text-xs font-medium text-gray-500">Último reporte</p>
                @if ($resumen['ultimo'])
                    <p class="text-lg font-bold text-gray-900 capitalize truncate">{{ $resumen['ultimo']->mes }}</p>
                    <p class="text-xs text-gray-500">
                        {{ $resumen['ultimo']->detalles_count }} cuadrillas ·
                        ${{ number_format($resumen['ultimo']->total, 2) }}
                    </p>
                @else
                    <p class="text-lg font-bold text-gray-400">—</p>
                @endif
            </div>
        </div>
    </div>

    {{-- Tabla --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <div class="p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-gray-100">
            <div>
                <h2 class="text-lg font-semibold text-gray-900">Reportes de recargas</h2>
                <p class="text-xs text-gray-500">Historial mensual de recargas por cuadrilla</p>
            </div>

            <div class="relative w-full sm:w-72">
                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                    <i class="fas fa-search text-xs"></i>
                </span>
                <input type="search" wire:model.live.debounce.300ms="search" aria-label="Buscar reportes"
                    placeholder="Buscar por mes o fecha…"
                    class="w-full pl-9 pr-3 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition">
            </div>
        </div>

        <div class="overflow-x-auto relative" wire:loading.class="opacity-60 pointer-events-none"
            wire:target="search, gotoPage, nextPage, previousPage, eliminarReporte">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th scope="col" class="px-5 py-3 text-left w-12">#</th>
                        <th scope="col" class="px-5 py-3 text-left">Periodo</th>
                        <th scope="col" class="px-5 py-3 text-center">Cuadrillas</th>
                        <th scope="col" class="px-5 py-3 text-right">Total</th>
                        <th scope="col" class="px-5 py-3 text-right w-32">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($reportes as $reporte)
                        @php
                            $abierto = $reporte->esDelMesActual();
                            $editable = $esAdmin || $abierto;
                        @endphp
                        <tr wire:key="reporte-{{ $reporte->id }}" class="hover:bg-gray-50/70 transition-colors">
                            <td class="px-5 py-3 text-gray-400 tabular-nums">{{ $reportes->firstItem() + $loop->index }}</td>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-2">
                                    <a href="{{ route('admin.reportes.edit', $reporte) }}"
                                        class="font-medium text-gray-900 capitalize hover:text-blue-600">
                                        {{ $reporte->mes }}
                                    </a>
                                    @if ($abierto)
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <i class="fas fa-lock-open text-[8px]"></i> MES EN CURSO
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-semibold bg-gray-100 text-gray-500"
                                            title="{{ $esAdmin ? 'Mes cerrado: como Admin puedes editarlo' : 'Mes cerrado: solo lectura' }}">
                                            <i class="fas fa-lock text-[8px]"></i> CERRADO
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-gray-500">
                                    <i class="far fa-clock mr-0.5"></i>
                                    Actualizado {{ \Illuminate\Support\Carbon::parse($reporte->fecha_registro)->translatedFormat('d M Y') }}
                                </p>
                            </td>
                            <td class="px-5 py-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-50 text-blue-700">
                                    <i class="fas fa-users text-[10px]"></i>{{ $reporte->detalles_count }}
                                </span>
                            </td>
                            <td class="px-5 py-3 text-right font-semibold text-emerald-600 tabular-nums">
                                ${{ number_format($reporte->total, 2) }}
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.reportes.edit', $reporte) }}"
                                        title="{{ $editable ? 'Editar reporte' : 'Ver reporte (solo lectura)' }}"
                                        aria-label="{{ $editable ? 'Editar' : 'Ver' }} reporte {{ $reporte->mes }}"
                                        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-500 hover:text-blue-600 hover:bg-blue-50 transition">
                                        <i class="fas {{ $editable ? 'fa-pen' : 'fa-eye' }} text-xs"></i>
                                    </a>

                                    @if ($esAdmin)
                                        <button type="button" title="Eliminar reporte"
                                            aria-label="Eliminar reporte {{ $reporte->mes }}"
                                            wire:click="eliminarReporte({{ $reporte->id }})"
                                            wire:confirm="¿Eliminar el reporte de {{ $reporte->mes }} ({{ $reporte->detalles_count }} cuadrillas)? Esta acción no se puede deshacer."
                                            wire:loading.attr="disabled"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 disabled:opacity-50 transition">
                                            <i class="fas fa-trash text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12">
                                <div class="flex flex-col items-center text-center gap-2">
                                    <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center">
                                        <i class="fas fa-file-circle-xmark"></i>
                                    </div>
                                    @if ($search !== '')
                                        <p class="text-sm font-medium text-gray-700">Sin resultados para “{{ $search }}”</p>
                                        <button type="button" wire:click="$set('search', '')"
                                            class="text-xs text-blue-600 hover:underline">Limpiar búsqueda</button>
                                    @else
                                        <p class="text-sm font-medium text-gray-700">Aún no hay reportes generados</p>
                                        @if ($esAdmin)
                                            <a href="{{ route('admin.reportes.create') }}"
                                                class="mt-1 inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg">
                                                <i class="fas fa-plus text-xs"></i> Crear el primer reporte
                                            </a>
                                        @endif
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($reportes->hasPages())
            <div class="px-5 py-3 border-t border-gray-100">
                {{ $reportes->links() }}
            </div>
        @endif
    </div>
</div>
