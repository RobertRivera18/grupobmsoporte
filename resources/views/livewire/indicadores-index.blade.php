@php
    $estilos = [
        'meta' => ['label' => 'En meta', 'pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'dot' => 'bg-emerald-500'],
        'riesgo' => ['label' => 'En riesgo', 'pill' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'dot' => 'bg-amber-500'],
        'critico' => ['label' => 'Crítico', 'pill' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'dot' => 'bg-rose-500'],
        'sin_dato' => ['label' => 'Sin evaluar', 'pill' => 'bg-slate-50 text-slate-500 ring-slate-500/20', 'dot' => 'bg-slate-300'],
    ];
    $num = function ($v) {
        if ($v === null) return '—';
        $t = number_format($v, 2, ',', '.');
        return rtrim(rtrim($t, '0'), ',');
    };
    $sentidos = \App\Livewire\IndicadoresIndex::SENTIDOS;
    $indicadores = $this->indicadores;
    $seguimiento = $this->seguimiento;
@endphp

<div x-data="{ q: '' }"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })"
    class="space-y-4">

    {{-- ================= ENCABEZADO ================= --}}
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2">
            <h2 class="text-base font-bold text-slate-900">Indicadores del área</h2>
            <span class="rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ $indicadores->count() }}</span>
        </div>
        <div class="flex items-center gap-2">
            @if ($indicadores->count() > 3)
                <div class="relative">
                    <i class="fas fa-magnifying-glass pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-slate-400"></i>
                    <input type="search" x-model="q" placeholder="Filtrar indicadores…"
                        class="w-52 rounded-xl border-slate-300 py-2 pl-9 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            @endif
            @if ($puedeCrear)
                <button type="button" wire:click="crear"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 active:scale-95">
                    <i class="fas fa-plus text-xs"></i> Nuevo indicador
                </button>
            @endif
        </div>
    </div>

    {{-- ================= LISTADO ================= --}}
    @if ($indicadores->isEmpty())
        <div class="flex flex-col items-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-16 text-center">
            <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-50 text-xl text-indigo-400"><i class="fas fa-chart-column"></i></span>
            <h3 class="text-sm font-semibold text-slate-700">Esta área aún no tiene indicadores</h3>
            <p class="mt-1 max-w-sm text-xs text-slate-500">Crea el primer indicador para empezar a registrar metas y seguimientos mensuales.</p>
            @if ($puedeCrear)
                <button type="button" wire:click="crear" class="mt-4 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                    Crear primer indicador
                </button>
            @endif
        </div>
    @else
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <ul class="divide-y divide-slate-100">
                @foreach ($indicadores as $indicador)
                    @php
                        $seg = $seguimiento[$indicador->id] ?? null;
                        $estado = $seg['estado'] ?? 'sin_dato';
                        [$sentidoTxt, $sentidoIcono, $sentidoClase] = $sentidos[$indicador->sentido] ?? $sentidos['ascendente'];
                        $url = route('admin.areas.indicadores.show', [$area, $indicador]);
                    @endphp
                    <li wire:key="indicador-{{ $indicador->id }}"
                        data-buscar="{{ mb_strtolower($indicador->nombre) }}"
                        x-show="!q || $el.dataset.buscar.includes(q.toLowerCase())"
                        class="group flex flex-col gap-3 px-5 py-4 transition hover:bg-slate-50/70 lg:flex-row lg:items-center">

                        <a href="{{ $url }}" class="flex min-w-0 flex-1 items-start gap-3">
                            <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $estilos[$estado]['dot'] }}" title="{{ $estilos[$estado]['label'] }}"></span>
                            <span class="min-w-0">
                                <span class="block font-semibold text-slate-800 group-hover:text-indigo-700">{{ $indicador->nombre }}</span>
                                <span class="mt-1 flex flex-wrap items-center gap-1.5 text-[11px]">
                                    <span class="inline-flex items-center gap-1 rounded-md bg-slate-100 px-1.5 py-0.5 text-slate-600">
                                        <i class="far fa-clock"></i> {{ $indicador->frecuencia->nombre ?? 'Sin frecuencia' }}
                                    </span>
                                    <span class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 ring-1 ring-inset {{ $sentidoClase }}" title="{{ $sentidoTxt }}">
                                        <i class="fas {{ $sentidoIcono }}"></i> {{ ucfirst($indicador->sentido ?? 'ascendente') }}
                                    </span>
                                    @if ($indicador->forma_calculo)
                                        <span class="hidden max-w-md truncate text-slate-400 md:inline" title="{{ $indicador->forma_calculo }}">· {{ $indicador->forma_calculo }}</span>
                                    @endif
                                </span>
                            </span>
                        </a>

                        {{-- Métricas del año en curso --}}
                        <div class="grid grid-cols-4 gap-2 text-center lg:w-[26rem] lg:shrink-0">
                            <div class="rounded-lg bg-slate-50 px-2 py-1.5">
                                <p class="text-[10px] uppercase tracking-wide text-slate-400">Meta {{ $anio }}</p>
                                <p class="text-sm font-bold tabular-nums text-slate-700">{{ $seg ? $num($seg['meta']) : '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-2 py-1.5">
                                <p class="text-[10px] uppercase tracking-wide text-slate-400">Resultado</p>
                                <p class="text-sm font-bold tabular-nums text-slate-700">{{ $seg ? $num($seg['resultado']) : '—' }}</p>
                            </div>
                            <div class="rounded-lg bg-slate-50 px-2 py-1.5">
                                <p class="text-[10px] uppercase tracking-wide text-slate-400">Reportes</p>
                                <p class="text-sm font-bold tabular-nums {{ $seg && $seg['reportados'] < $seg['esperados'] ? 'text-rose-600' : 'text-slate-700' }}">
                                    {{ $seg && $seg['esperados'] ? $seg['reportados'] . '/' . $seg['esperados'] : '—' }}
                                </p>
                            </div>
                            <div class="flex items-center justify-center">
                                @if ($seg)
                                    <span class="inline-flex rounded-full px-2 py-1 text-[11px] font-semibold ring-1 ring-inset {{ $estilos[$estado]['pill'] }}">
                                        {{ $seg['ratio'] !== null ? number_format($seg['ratio'] * 100, 0, ',', '.') . '%' : 'S/E' }}
                                    </span>
                                @else
                                    <span class="text-[11px] italic text-slate-400" title="No hay meta registrada para {{ $anio }}">Sin año {{ $anio }}</span>
                                @endif
                            </div>
                        </div>

                        {{-- Acciones --}}
                        <div class="flex items-center justify-end gap-0.5 lg:w-28 lg:shrink-0">
                            <a href="{{ $url }}" title="Ver seguimiento"
                                class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600"><i class="fas fa-eye text-xs"></i></a>
                            @if ($puedeGestionar)
                                <button type="button" wire:click="editIndicador({{ $indicador->id }})" title="Editar"
                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-amber-600"><i class="fas fa-pen text-xs"></i></button>
                                <button type="button" title="Eliminar"
                                    x-on:click="Swal.fire({
                                        title: '¿Eliminar indicador?',
                                        html: @js('<b>' . e($indicador->nombre) . '</b><br><small>Se eliminará también todo su histórico de metas y seguimientos. Esta acción no se puede deshacer.</small>'),
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonText: 'Sí, eliminar',
                                        cancelButtonText: 'Cancelar',
                                        confirmButtonColor: '#e11d48',
                                        reverseButtons: true,
                                    }).then((r) => r.isConfirmed && $wire.destroyIndicador({{ $indicador->id }}))"
                                    class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600"><i class="fas fa-trash text-xs"></i></button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- ================= MODAL CREAR / EDITAR ================= --}}
    <div x-data="{ abierto: @entangle('mostrarFormulario') }" x-show="abierto" x-cloak
        x-on:keydown.escape.window="abierto && $wire.cerrarFormulario()"
        class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4" role="dialog" aria-modal="true">
        <div x-show="abierto" x-transition.opacity class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="cerrarFormulario"></div>

        <form wire:submit="save" x-show="abierto"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
            x-init="$watch('abierto', v => v && $nextTick(() => $refs.nombre?.focus()))"
            class="relative flex max-h-[95vh] w-full max-w-xl flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">

            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl {{ $editingIndicadorId ? 'bg-amber-50 text-amber-600' : 'bg-indigo-50 text-indigo-600' }}">
                        <i class="fas {{ $editingIndicadorId ? 'fa-pen' : 'fa-plus' }}"></i>
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-900">{{ $editingIndicadorId ? 'Editar indicador' : 'Nuevo indicador' }}</h3>
                        <p class="text-xs text-slate-500">{{ $area->nombre }}</p>
                    </div>
                </div>
                <button type="button" wire:click="cerrarFormulario" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100 hover:text-slate-600" aria-label="Cerrar">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-5 overflow-y-auto px-6 py-5">
                <div>
                    <label for="ind-nombre" class="mb-1 block text-sm font-semibold text-slate-700">Nombre <span class="text-rose-500">*</span></label>
                    <input id="ind-nombre" x-ref="nombre" type="text" wire:model="nombre" maxlength="255" placeholder="Ej. Tiempo de respuesta promedio"
                        class="w-full rounded-xl text-sm shadow-sm focus:ring-indigo-500 @error('nombre') border-rose-400 @else border-slate-300 focus:border-indigo-500 @enderror">
                    @error('nombre') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="ind-forma" class="mb-1 block text-sm font-semibold text-slate-700">Forma de cálculo</label>
                    <textarea id="ind-forma" wire:model="forma_calculo" rows="3" placeholder="Ej. (Tickets resueltos a tiempo / Tickets totales) × 100"
                        class="w-full rounded-xl text-sm shadow-sm focus:ring-indigo-500 @error('forma_calculo') border-rose-400 @else border-slate-300 focus:border-indigo-500 @enderror"></textarea>
                    @error('forma_calculo') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <fieldset>
                    <legend class="mb-2 text-sm font-semibold text-slate-700">Comportamiento deseado <span class="text-rose-500">*</span></legend>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-3">
                        @foreach ($sentidos as $valor => [$txt, $icono])
                            <label class="flex cursor-pointer flex-col gap-1 rounded-xl border p-3 text-xs transition has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50/60 has-[:checked]:ring-1 has-[:checked]:ring-indigo-500 border-slate-200 hover:border-slate-300">
                                <input type="radio" wire:model="sentido" value="{{ $valor }}" class="sr-only">
                                <span class="flex items-center gap-1.5 font-semibold text-slate-800"><i class="fas {{ $icono }} text-indigo-500"></i> {{ ucfirst($valor) }}</span>
                                <span class="text-slate-500">{{ $txt }}</span>
                            </label>
                        @endforeach
                    </div>
                    @error('sentido') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </fieldset>

                <div>
                    <label for="ind-frecuencia" class="mb-1 block text-sm font-semibold text-slate-700">Frecuencia de medición <span class="text-rose-500">*</span></label>
                    <select id="ind-frecuencia" wire:model="frecuencia_id"
                        class="w-full rounded-xl bg-white text-sm shadow-sm focus:ring-indigo-500 @error('frecuencia_id') border-rose-400 @else border-slate-300 focus:border-indigo-500 @enderror">
                        <option value="">Seleccione una frecuencia</option>
                        @foreach ($this->frecuencias as $freq)
                            <option value="{{ $freq->id }}">{{ $freq->nombre }}</option>
                        @endforeach
                    </select>
                    @error('frecuencia_id') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" wire:click="cerrarFormulario" class="rounded-xl px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="save"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 disabled:opacity-70">
                    <i class="fas fa-floppy-disk" wire:loading.remove wire:target="save"></i>
                    <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="save"></i>
                    {{ $editingIndicadorId ? 'Guardar cambios' : 'Crear indicador' }}
                </button>
            </div>
        </form>
    </div>
</div>
