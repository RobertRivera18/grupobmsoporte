<div class="bg-white rounded-xl border border-gray-100 shadow-sm"
    x-data="{
        enviando: false,
        async confirmar(form) {
            // Sincroniza observaciones pendientes (wire:model.blur) antes de leer el estado.
            await $wire.$commit();
            const estado = this.$refs.estado.dataset;

            const r = await Swal.fire({
                icon: 'question',
                title: '¿Guardar cambios?',
                text: `Se actualizará el reporte con ${estado.cantidad} cuadrilla(s) por $${estado.total}.`,
                showCancelButton: true,
                confirmButtonText: 'Sí, guardar',
                cancelButtonText: 'Revisar',
                confirmButtonColor: '#2563eb',
                reverseButtons: true,
            });
            if (!r.isConfirmed) return;

            this.enviando = true;
            form.querySelector('[type=submit]').disabled = true;
            this.$nextTick(() => form.submit());
        }
    }"
    x-on:beforeunload.window="if ($refs.estado.dataset.dirty === '1' && !enviando) { $event.preventDefault(); $event.returnValue = ''; }">

    {{-- Estado actual leído por Alpine (se actualiza en cada render de Livewire). --}}
    <span x-ref="estado" class="hidden"
        data-dirty="{{ $hayCambios ? '1' : '0' }}"
        data-cantidad="{{ $cantidad }}"
        data-total="{{ number_format($total, 2) }}"></span>

    {{-- Encabezado --}}
    <div class="p-5 border-b border-gray-100 flex flex-col lg:flex-row lg:items-start justify-between gap-4">
        <div>
            @if ($soloLectura)
                <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                    <i class="fas fa-lock text-[10px]"></i> Reporte cerrado · solo lectura
                </span>
            @else
                <span class="text-xs font-semibold text-blue-600 uppercase tracking-wider">Editar reporte</span>
            @endif
            <h2 class="text-xl font-bold text-gray-900 mt-0.5 capitalize">Recargas de {{ $reporte->mes ?? 'N/A' }}</h2>
            <p class="text-xs text-gray-500 mt-1">
                <i class="far fa-clock mr-0.5"></i>
                Última actualización:
                {{ \Illuminate\Support\Carbon::parse($reporte->fecha_registro)->translatedFormat('d \d\e F Y') }}
                @if (array_key_exists($rol, \App\Models\Cuadrilla::CIUDAD_POR_ROL))
                    · <span class="text-amber-600">Solo ves las cuadrillas de tu ciudad</span>
                @endif
            </p>
        </div>

        <div class="grid grid-cols-3 gap-2 shrink-0 text-center">
            <div class="px-3 py-2 rounded-lg bg-gray-50 border border-gray-100">
                <p class="text-[11px] text-gray-500">Guardadas</p>
                <p class="text-sm font-semibold text-gray-900 tabular-nums">{{ count($originales) }}</p>
            </div>
            <div class="px-3 py-2 rounded-lg bg-gray-50 border border-gray-100">
                <p class="text-[11px] text-gray-500">Valor c/u</p>
                <p class="text-sm font-semibold text-gray-900 tabular-nums">${{ number_format($valorRecarga, 2) }}</p>
            </div>
            <div class="px-3 py-2 rounded-lg bg-emerald-50 border border-emerald-100">
                <p class="text-[11px] text-emerald-700">Total guardado</p>
                <p class="text-sm font-semibold text-emerald-700 tabular-nums">${{ number_format($reporte->total, 2) }}</p>
            </div>
        </div>
    </div>

    @if ($soloLectura)
        <div class="mx-5 mt-5 p-3 rounded-lg bg-gray-50 border border-gray-200 flex items-start gap-3 text-sm">
            <i class="fas fa-circle-info text-gray-400 mt-0.5"></i>
            <p class="text-gray-600">
                Este reporte pertenece a un mes ya cerrado
                (generado el {{ $reporte->created_at?->translatedFormat('d \d\e F Y') }}).
                Solo se puede modificar el reporte del mes en curso; puedes consultarlo y exportarlo a Excel.
            </p>
        </div>
    @endif

    {{-- Filtros --}}
    <div class="p-5 pb-4 space-y-3">
        @include('livewire.recargas.partials.toolbar', [
            'mostrarCiudades' => !array_key_exists($rol, \App\Models\Cuadrilla::CIUDAD_POR_ROL),
        ])

        <label class="inline-flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" wire:model.live="soloSeleccionadas"
                class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500">
            <span class="text-xs text-gray-600">{{ $soloLectura ? 'Mostrar solo las incluidas en el reporte' : 'Mostrar solo las seleccionadas' }}</span>
        </label>
    </div>

    <form action="{{ route('admin.reportes.update', $reporte) }}" method="POST"
        x-on:submit.prevent="{{ $soloLectura ? '' : 'confirmar($el)' }}">
        @csrf
        @method('PUT')

        {{-- Se envía la observación de cada seleccionada (aunque esté vacía) para permitir borrarla. --}}
        @foreach ($seleccionadas as $id)
            <input type="hidden" name="seleccionadas[]" value="{{ $id }}">
            <input type="hidden" name="observaciones[{{ $id }}]" value="{{ $observaciones[$id] ?? '' }}">
        @endforeach

        {{-- Tabla --}}
        <div class="px-5">
            <div class="overflow-x-auto rounded-lg border border-gray-200" wire:loading.class="opacity-60"
                wire:target="search, filtrarCiudad, toggleVisibles, soloSeleccionadas, limpiarFiltros, descartarCambios">
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 text-xs font-semibold text-gray-500 uppercase tracking-wider">
                            <th scope="col" class="px-4 py-3 w-10 text-center">
                                @unless ($soloLectura)
                                    @include('livewire.recargas.partials.check-header', ['estado' => $estadoHeader])
                                @endunless
                            </th>
                            <th scope="col" class="px-4 py-3 text-left">Cuadrilla</th>
                            <th scope="col" class="px-4 py-3 text-left">Integrantes</th>
                            <th scope="col" class="px-4 py-3 text-left">Líneas</th>
                            <th scope="col" class="px-4 py-3 text-right">Recarga</th>
                            <th scope="col" class="px-4 py-3 text-left w-56">Observación</th>
                        </tr>
                    </thead>

                    <tbody class="divide-y divide-gray-100">
                        @forelse ($cuadrillas as $cuadrilla)
                            @php
                                $id = $cuadrilla->id;
                                $marcada = in_array($id, array_map('intval', $seleccionadas));
                                $original = in_array($id, $originales);
                                $obs = $observaciones[$id] ?? null;
                                $tieneObs = filled($obs);
                            @endphp
                            {{-- La clave incluye si tiene nota para que Alpine reinicie el estado del botón. --}}
                            <tr wire:key="cuadrilla-row-{{ $id }}-{{ $tieneObs ? 1 : 0 }}"
                                x-data="{ showObs: {{ $tieneObs ? 'true' : 'false' }} }"
                                @unless ($soloLectura)
                                    x-on:click="if (!$event.target.closest('input, textarea, label, a, button')) $refs.check.click()"
                                @endunless
                                @class([
                                    'transition-colors align-top',
                                    'cursor-pointer' => !$soloLectura,
                                    'bg-blue-50/60 hover:bg-blue-50' => $marcada && $original,
                                    'bg-emerald-50/70 hover:bg-emerald-50' => $marcada && !$original,
                                    'bg-red-50/50 hover:bg-red-50' => !$marcada && $original,
                                    'hover:bg-gray-50' => !$marcada && !$original,
                                ])>
                                <td class="px-4 py-3 text-center">
                                    @if ($soloLectura)
                                        <i @class([
                                            'fas mt-1 text-xs',
                                            'fa-circle-check text-blue-600' => $marcada,
                                            'fa-circle text-gray-200' => !$marcada,
                                        ]) title="{{ $marcada ? 'Incluida en el reporte' : 'No incluida' }}"></i>
                                    @else
                                        <input type="checkbox" x-ref="check" wire:model.live="seleccionadas"
                                            value="{{ $id }}" id="cuadrilla-{{ $id }}"
                                            class="w-4 h-4 mt-0.5 rounded border-gray-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                                    @endif
                                </td>

                                <td class="px-4 py-3">
                                    <label for="cuadrilla-{{ $id }}"
                                        class="block font-semibold text-gray-900 cursor-pointer">{{ $cuadrilla->cua_nombre }}</label>
                                    <div class="mt-1 flex flex-wrap items-center gap-1">
                                        @include('livewire.recargas.partials.ciudad-badge')
                                        @if ($marcada && !$original)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-emerald-100 text-emerald-700">NUEVA</span>
                                        @elseif (!$marcada && $original)
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-red-100 text-red-700">SE QUITARÁ</span>
                                        @endif
                                        @if ($cuadrilla->equiposActivos->isEmpty())
                                            <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-amber-100 text-amber-700"
                                                title="Esta cuadrilla ya no tiene una línea activa asignada">SIN LÍNEA</span>
                                        @endif
                                    </div>
                                </td>

                                <td class="px-4 py-3">@include('livewire.recargas.partials.integrantes')</td>
                                <td class="px-4 py-3">@include('livewire.recargas.partials.lineas')</td>

                                <td @class([
                                    'px-4 py-3 text-right font-mono font-medium tabular-nums',
                                    'text-gray-900' => $marcada,
                                    'text-gray-400 line-through' => !$marcada,
                                ])>
                                    ${{ number_format($valorRecarga, 2) }}
                                </td>

                                <td class="px-4 py-3">
                                    @if ($this->puedeEditarObservaciones && $marcada)
                                        <div>
                                            <button type="button" x-on:click="showObs = !showObs"
                                                x-bind:aria-expanded="showObs"
                                                @class([
                                                    'inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-md transition-colors',
                                                    'bg-blue-50 text-blue-700 hover:bg-blue-100' => $tieneObs,
                                                    'bg-gray-100 text-gray-600 hover:bg-gray-200' => !$tieneObs,
                                                ])>
                                                <i class="fas text-[10px]" x-bind:class="showObs ? 'fa-xmark' : '{{ $tieneObs ? 'fa-pen' : 'fa-plus' }}'"></i>
                                                <span x-text="showObs ? 'Cerrar' : '{{ $tieneObs ? 'Editar nota' : 'Agregar nota' }}'"></span>
                                            </button>

                                            @if ($tieneObs)
                                                <p x-show="!showObs" class="mt-1 text-xs text-gray-600 line-clamp-2" title="{{ $obs }}">{{ $obs }}</p>
                                            @endif

                                            <div x-show="showObs" x-collapse class="mt-2" x-data="{ len: {{ mb_strlen((string) $obs) }} }">
                                                <textarea rows="2" maxlength="255"
                                                    wire:model.blur="observaciones.{{ $id }}"
                                                    x-on:input="len = $el.value.length"
                                                    placeholder="Escribe una observación…"
                                                    class="w-full text-xs p-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 outline-none resize-y"></textarea>
                                                <p class="text-[10px] text-right" x-bind:class="len > 230 ? 'text-amber-600' : 'text-gray-400'">
                                                    <span x-text="len"></span>/255
                                                </p>
                                            </div>
                                        </div>
                                    @elseif ($tieneObs)
                                        <p class="text-xs text-gray-600 line-clamp-2" title="{{ $obs }}">{{ $obs }}</p>
                                    @else
                                        <span class="text-xs text-gray-300">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-12">
                                    <div class="flex flex-col items-center text-center gap-2">
                                        <div class="w-12 h-12 rounded-full bg-gray-100 text-gray-400 flex items-center justify-center">
                                            <i class="fas fa-users-slash"></i>
                                        </div>
                                        <p class="text-sm font-medium text-gray-700">Ninguna cuadrilla coincide con los filtros</p>
                                        <button type="button" wire:click="limpiarFiltros"
                                            class="text-xs text-blue-600 hover:underline">Limpiar filtros</button>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($errors->any())
                <div class="mt-3 p-3 bg-red-50 border border-red-200 rounded-lg text-red-600 text-sm flex items-start gap-2">
                    <i class="fas fa-circle-exclamation mt-0.5"></i>
                    <ul class="space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>

        {{-- Barra de acción fija --}}
        <div class="sticky bottom-0 z-10 mt-5 px-5 py-4 bg-white/95 backdrop-blur border-t border-gray-200 rounded-b-xl
                    flex flex-col xl:flex-row xl:items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm">
                <div>
                    <p class="text-xs text-gray-500">{{ $soloLectura ? 'Cuadrillas' : 'Seleccionadas' }}</p>
                    <p class="font-semibold text-gray-900 tabular-nums">{{ $cantidad }}</p>
                </div>
                <div>
                    <p class="text-xs text-gray-500">{{ $soloLectura ? 'Total' : 'Nuevo total' }}</p>
                    <p class="text-lg font-bold text-emerald-600 tabular-nums">${{ number_format($total, 2) }}</p>
                </div>

                @if ($hayCambios)
                    <div class="flex flex-wrap items-center gap-1.5">
                        <span class="inline-flex items-center gap-1 px-2 py-1 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                            <i class="fas fa-circle text-[6px]"></i> Cambios sin guardar
                        </span>
                        @if ($cambios['agregadas'])
                            <span class="px-2 py-1 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700">+{{ $cambios['agregadas'] }}</span>
                        @endif
                        @if ($cambios['quitadas'])
                            <span class="px-2 py-1 rounded-md text-xs font-medium bg-red-50 text-red-700">−{{ $cambios['quitadas'] }}</span>
                        @endif
                        @if ($cambios['observaciones'])
                            <span class="px-2 py-1 rounded-md text-xs font-medium bg-blue-50 text-blue-700">
                                <i class="fas fa-comment text-[10px]"></i> {{ $cambios['observaciones'] }}
                            </span>
                        @endif
                        <button type="button" wire:click="descartarCambios"
                            wire:confirm="¿Descartar todos los cambios sin guardar?"
                            class="text-xs text-gray-500 hover:text-red-600 hover:underline ml-1">
                            Descartar
                        </button>
                    </div>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.reportes.index') }}"
                    class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg transition">
                    Volver
                </a>

                <button type="button" wire:click="generarExcel" wire:loading.attr="disabled" wire:target="generarExcel"
                    @disabled($cantidad === 0)
                    class="inline-flex items-center gap-2 bg-white border border-emerald-600 text-emerald-700 hover:bg-emerald-50 font-medium text-sm px-4 py-2.5 rounded-lg transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-file-excel text-xs" wire:loading.remove wire:target="generarExcel"></i>
                    <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="generarExcel"></i>
                    <span wire:loading.remove wire:target="generarExcel">Exportar Excel</span>
                    <span wire:loading wire:target="generarExcel">Generando…</span>
                </button>

                @unless ($soloLectura)
                    <button type="submit" @disabled($cantidad === 0)
                        class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white font-medium text-sm px-5 py-2.5 rounded-lg shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed">
                        <i class="fas fa-check text-xs" x-show="!enviando"></i>
                        <i class="fas fa-circle-notch fa-spin text-xs" x-show="enviando" x-cloak></i>
                        <span x-text="enviando ? 'Guardando…' : 'Guardar cambios'">Guardar cambios</span>
                    </button>
                @endunless
            </div>
        </div>
    </form>
</div>
