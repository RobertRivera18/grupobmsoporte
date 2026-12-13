<div class="bg-white rounded-xl border border-gray-100 shadow-sm">
    {{-- Encabezado --}}
    <div class="p-5 border-b border-gray-100 flex flex-col sm:flex-row sm:items-start justify-between gap-4">
        <div>
            <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Nuevo reporte</span>
            <h2 class="text-xl font-bold text-gray-900 mt-0.5">
                Recargas de <span class="capitalize">{{ $periodo }}</span>
            </h2>
            <p class="text-sm text-gray-500 mt-1">
                Selecciona las cuadrillas con línea activa que recibirán la recarga de este mes.
            </p>
        </div>

        <div class="flex items-center gap-2 px-3 py-2 rounded-lg bg-gray-50 border border-gray-100 shrink-0">
            <i class="fas fa-tag text-gray-400 text-xs"></i>
            <span class="text-xs text-gray-500">Valor por recarga</span>
            <span class="text-sm font-semibold text-gray-900 tabular-nums">${{ number_format($valorRecarga, 2) }}</span>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="p-5 pb-4">
        @include('livewire.recargas.partials.toolbar', ['mostrarCiudades' => true])
    </div>

    {{-- Tabla --}}
    <div class="px-5">
        <div class="overflow-x-auto rounded-lg border border-gray-200" wire:loading.class="opacity-60"
            wire:target="search, filtrarCiudad, toggleVisibles, deseleccionarTodas, limpiarFiltros">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                        <th scope="col" class="px-4 py-3 w-10 text-center">
                            @include('livewire.recargas.partials.check-header', ['estado' => $estadoHeader])
                        </th>
                        <th scope="col" class="px-4 py-3 text-left">Cuadrilla</th>
                        <th scope="col" class="px-4 py-3 text-left">Líneas</th>
                        <th scope="col" class="px-4 py-3 text-left">Integrantes</th>
                        <th scope="col" class="px-4 py-3 text-right">Recarga</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($cuadrillas as $cuadrilla)
                        @php $marcada = in_array($cuadrilla->id, array_map('intval', $seleccionadas)); @endphp
                        <tr wire:key="cuadrilla-row-{{ $cuadrilla->id }}"
                            x-data
                            x-on:click="if (!$event.target.closest('input, label, a, button')) $refs.check.click()"
                            @class([
                                'cursor-pointer transition-colors',
                                'bg-blue-50/60 hover:bg-blue-50' => $marcada,
                                'hover:bg-gray-50' => !$marcada,
                            ])>
                            <td class="px-4 py-3 text-center">
                                <input type="checkbox" x-ref="check" wire:model.live="seleccionadas"
                                    value="{{ $cuadrilla->id }}" id="cuadrilla-{{ $cuadrilla->id }}"
                                    class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                            </td>
                            <td class="px-4 py-3">
                                <label for="cuadrilla-{{ $cuadrilla->id }}"
                                    class="block font-semibold text-gray-900 cursor-pointer">{{ $cuadrilla->cua_nombre }}</label>
                                <div class="mt-1">@include('livewire.recargas.partials.ciudad-badge')</div>
                            </td>
                            <td class="px-4 py-3">@include('livewire.recargas.partials.lineas')</td>
                            <td class="px-4 py-3">@include('livewire.recargas.partials.integrantes')</td>
                            <td @class([
                                'px-4 py-3 text-right font-mono font-medium tabular-nums',
                                'text-gray-900' => $marcada,
                                'text-gray-400' => !$marcada,
                            ])>
                                ${{ number_format($valorRecarga, 2) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-12">
                                <div class="flex flex-col items-center text-center gap-2">
                                    <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center">
                                        <i class="fas fa-users-slash"></i>
                                    </div>
                                    @if ($search !== '' || $ciudad !== '')
                                        <p class="text-sm font-medium text-gray-700">Ninguna cuadrilla coincide con los filtros</p>
                                        <button type="button" wire:click="limpiarFiltros"
                                            class="text-xs text-blue-600 hover:underline">Limpiar filtros</button>
                                    @else
                                        <p class="text-sm font-medium text-gray-700">No hay cuadrillas con línea activa asignada</p>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Barra de acción fija --}}
    <div class="sticky bottom-0 z-10 mt-5 px-5 py-4 bg-white/95 backdrop-blur border-t border-gray-200 rounded-b-xl
                flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="flex items-center gap-5 text-sm">
            <div>
                <p class="text-xs text-gray-500">Seleccionadas</p>
                <p class="font-semibold text-gray-900 tabular-nums">
                    {{ $cantidad }} <span class="text-gray-400 font-normal">/ {{ $conteo[''] }}</span>
                </p>
            </div>
            <div>
                <p class="text-xs text-gray-500">Total del reporte</p>
                <p class="text-lg font-bold text-emerald-600 tabular-nums">${{ number_format($total, 2) }}</p>
            </div>
            @if ($cantidad > 0)
                <button type="button" wire:click="deseleccionarTodas"
                    class="text-xs text-gray-500 hover:text-red-600 underline-offset-2 hover:underline">
                    Quitar selección
                </button>
            @endif
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.reportes.index') }}"
                class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg transition">
                Cancelar
            </a>
            <button type="button" wire:click="generarReporte"
                wire:confirm="¿Generar el reporte de {{ $periodo }} con {{ $cantidad }} cuadrilla(s) por ${{ number_format($total, 2) }}?"
                wire:loading.attr="disabled" wire:target="generarReporte"
                @disabled($cantidad === 0)
                class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed text-white text-sm font-medium px-5 py-2.5 rounded-lg shadow-sm transition">
                <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="generarReporte"></i>
                <i class="fas fa-file-circle-plus text-xs" wire:loading.remove wire:target="generarReporte"></i>
                Generar reporte
            </button>
        </div>
    </div>
</div>
