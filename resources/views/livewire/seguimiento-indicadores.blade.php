@php
    $estilos = [
        'meta' => ['dot' => 'bg-emerald-500', 'texto' => 'text-emerald-600', 'pill' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'label' => 'Meta cumplida'],
        'riesgo' => ['dot' => 'bg-amber-500', 'texto' => 'text-amber-600', 'pill' => 'bg-amber-50 text-amber-700 ring-amber-600/20', 'label' => 'En riesgo'],
        'critico' => ['dot' => 'bg-rose-500', 'texto' => 'text-rose-600', 'pill' => 'bg-rose-50 text-rose-700 ring-rose-600/20', 'label' => 'Fuera de meta'],
        'sin_dato' => ['dot' => 'bg-slate-300', 'texto' => 'text-slate-400', 'pill' => 'bg-slate-50 text-slate-500 ring-slate-500/20', 'label' => 'Sin evaluar'],
    ];
    $num = function ($v) {
        if ($v === null || $v === '') return '—';
        $t = number_format((float) $v, 2, ',', '.');
        return rtrim(rtrim($t, '0'), ',');
    };
    $anios = $this->anios;
    $sel = $this->anioSeleccionado;
@endphp

<div class="space-y-5"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3000, timerProgressBar: true, showConfirmButton: false })">

    @if ($anios->isEmpty())
        <div class="flex flex-col items-center rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center">
            <span class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400"><i class="fas fa-calendar-plus"></i></span>
            <h4 class="text-sm font-semibold text-slate-700">Aún no hay años registrados</h4>
            <p class="mt-1 max-w-sm text-xs text-slate-500">Registra el primer año con su meta para empezar a capturar los valores de cada periodo.</p>
            @if ($puedeEditar)
                <button type="button" wire:click="nuevoAnio" class="mt-4 rounded-xl bg-indigo-600 px-4 py-2 text-xs font-semibold text-white hover:bg-indigo-700">
                    <i class="fas fa-plus mr-1"></i> Registrar primer año
                </button>
            @endif
        </div>
    @else
        {{-- ================= PESTAÑAS DE AÑOS ================= --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="-mx-1 flex gap-2 overflow-x-auto px-1 pb-1" role="tablist">
                @foreach ($anios as $a)
                    @php
                        $r = $resumen[$a->id];
                        $activo = (int) $anioAbierto === (int) $a->anio;
                    @endphp
                    <button type="button" role="tab" aria-selected="{{ $activo ? 'true' : 'false' }}"
                        wire:key="tab-{{ $a->id }}" wire:click="abrirAnio({{ $a->anio }})"
                        class="flex shrink-0 items-center gap-2 rounded-xl border px-3.5 py-2 text-sm transition {{ $activo ? 'border-indigo-500 bg-indigo-50 font-semibold text-indigo-700 shadow-sm' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300' }}">
                        <span class="h-2 w-2 rounded-full {{ $estilos[$r['estado']]['dot'] }}"></span>
                        {{ $a->anio }}
                        @if ($r['ratio'] !== null)
                            <span class="text-xs font-semibold tabular-nums {{ $estilos[$r['estado']]['texto'] }}">{{ number_format($r['ratio'] * 100, 0) }}%</span>
                        @endif
                        @if ((int) $a->anio === (int) now()->year)
                            <span class="rounded bg-emerald-100 px-1 text-[9px] font-bold uppercase text-emerald-700">Actual</span>
                        @endif
                    </button>
                @endforeach
            </div>
            @if ($puedeEditar)
                <button type="button" wire:click="nuevoAnio"
                    class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-slate-800">
                    <i class="fas fa-plus text-xs"></i> Registrar año
                </button>
            @endif
        </div>

        {{-- ================= RESUMEN DEL AÑO SELECCIONADO ================= --}}
        @if ($sel)
            @php
                $r = $resumen[$sel->id];
                $diferencia = $sel->meta !== null && $sel->resultado_obtenido !== null ? (float) $sel->resultado_obtenido - (float) $sel->meta : null;
            @endphp
            <section wire:key="resumen-{{ $sel->id }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex items-center gap-3">
                        <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-indigo-50 text-lg font-black text-indigo-600">
                            <i class="fas fa-calendar-check"></i>
                        </span>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-lg font-bold text-slate-900">Año {{ $sel->anio }}</h3>
                                <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 ring-inset {{ $estilos[$r['estado']]['pill'] }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $estilos[$r['estado']]['dot'] }}"></span>{{ $estilos[$r['estado']]['label'] }}
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">{{ $sel->seguimientos_count }} de {{ $totalPeriodos }} periodos registrados</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-1">
                        @if ($puedeEditar)
                            <button type="button" wire:click="editarAnio({{ $sel->id }})"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-100">
                                <i class="fas fa-pen text-amber-500"></i> Editar meta
                            </button>
                        @endif
                        @if ($puedeEliminar)
                            <button type="button"
                                x-on:click="Swal.fire({
                                    title: '¿Eliminar el año {{ $sel->anio }}?',
                                    text: 'Se borrarán la meta, los valores y las revisiones de ese año. No se puede deshacer.',
                                    icon: 'warning', showCancelButton: true, reverseButtons: true,
                                    confirmButtonText: 'Sí, eliminar', cancelButtonText: 'Cancelar', confirmButtonColor: '#e11d48',
                                }).then((r) => r.isConfirmed && $wire.eliminarAnio({{ $sel->id }}))"
                                class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-rose-50 hover:text-rose-600">
                                <i class="fas fa-trash"></i> Eliminar
                            </button>
                        @endif
                    </div>
                </div>

                <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400"><i class="fas fa-bullseye"></i> Meta</dt>
                        <dd class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">{{ $num($sel->meta) }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400"><i class="fas fa-chart-line"></i> Resultado</dt>
                        <dd class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">{{ $num($sel->resultado_obtenido) }}</dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400"><i class="fas fa-percent"></i> Cumplimiento</dt>
                        <dd class="mt-0.5 text-xl font-bold tabular-nums {{ $estilos[$r['estado']]['texto'] }}">
                            {{ $r['ratio'] === null ? '—' : number_format($r['ratio'] * 100, 1, ',', '.') . '%' }}
                        </dd>
                    </div>
                    <div class="rounded-xl bg-slate-50 px-4 py-3">
                        <dt class="text-[10px] font-semibold uppercase tracking-wide text-slate-400"><i class="fas fa-right-left"></i> Diferencia vs meta</dt>
                        <dd class="mt-0.5 text-xl font-bold tabular-nums text-slate-900">
                            {{ $diferencia === null ? '—' : ($diferencia > 0 ? '+' : '') . $num($diferencia) }}
                        </dd>
                    </div>
                </dl>
            </section>

            {{-- Solo se monta la captura del año abierto (antes se montaban todos los años a la vez). --}}
            <livewire:seguimiento-por-anio :anio="$sel" :key="'seg-anio-' . $sel->id" />
        @endif
    @endif

    {{-- ================= MODAL AÑO ================= --}}
    <div x-data="{ abierto: @entangle('mostrarModal') }" x-show="abierto" x-cloak
        x-on:keydown.escape.window="abierto && $wire.cerrarModal()"
        class="fixed inset-0 z-50 flex items-end justify-center sm:items-center sm:p-4" role="dialog" aria-modal="true">
        <div x-show="abierto" x-transition.opacity class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" wire:click="cerrarModal"></div>

        <form wire:submit="guardarAnio" x-show="abierto"
            x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-4 opacity-0 sm:scale-95" x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            class="relative w-full max-w-md overflow-hidden rounded-t-2xl bg-white shadow-2xl sm:rounded-2xl">
            <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                <h3 class="font-bold text-slate-900">{{ $editandoAnioId ? 'Editar año' : 'Registrar año' }}</h3>
                <button type="button" wire:click="cerrarModal" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100" aria-label="Cerrar"><i class="fas fa-xmark"></i></button>
            </div>

            <div class="space-y-4 px-6 py-5">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label for="seg-anio" class="mb-1 block text-sm font-semibold text-slate-700">Año <span class="text-rose-500">*</span></label>
                        <input id="seg-anio" type="number" wire:model="anio" min="2000" max="2100"
                            class="w-full rounded-xl text-sm shadow-sm focus:ring-indigo-500 @error('anio') border-rose-400 @else border-slate-300 focus:border-indigo-500 @enderror">
                        @error('anio') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="seg-meta" class="mb-1 block text-sm font-semibold text-slate-700">Meta <span class="text-rose-500">*</span></label>
                        <input id="seg-meta" type="number" step="0.01" wire:model="meta" placeholder="Ej. 95"
                            class="w-full rounded-xl text-sm shadow-sm focus:ring-indigo-500 @error('meta') border-rose-400 @else border-slate-300 focus:border-indigo-500 @enderror">
                        @error('meta') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>
                <p class="-mt-2 text-[11px] text-slate-400">
                    {{ match ($indicador->sentido) { 'descendente' => 'Indicador descendente: el resultado debe quedar por debajo de la meta.', 'mantenimiento' => 'Indicador de mantenimiento: el resultado debe igualar la meta.', default => 'Indicador ascendente: el resultado debe alcanzar o superar la meta.' } }}
                </p>
                <div>
                    <label for="seg-obs" class="mb-1 block text-sm font-semibold text-slate-700">Observación</label>
                    <textarea id="seg-obs" wire:model="observacion_anio" rows="3" maxlength="2000"
                        class="w-full rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"></textarea>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/60 px-6 py-4 sm:flex-row sm:justify-end">
                <button type="button" wire:click="cerrarModal" class="rounded-xl px-4 py-2.5 text-sm font-medium text-slate-600 hover:bg-slate-100">Cancelar</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="guardarAnio"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700 disabled:opacity-70">
                    <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="guardarAnio"></i>
                    {{ $editandoAnioId ? 'Guardar cambios' : 'Registrar año' }}
                </button>
            </div>
        </form>
    </div>
</div>
