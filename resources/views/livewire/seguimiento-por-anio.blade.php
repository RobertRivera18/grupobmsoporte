@php
    $estilos = [
        'meta' => ['borde' => 'border-emerald-300 bg-emerald-50/50', 'pill' => 'bg-emerald-100 text-emerald-700', 'texto' => 'text-emerald-600'],
        'riesgo' => ['borde' => 'border-amber-300 bg-amber-50/50', 'pill' => 'bg-amber-100 text-amber-700', 'texto' => 'text-amber-600'],
        'critico' => ['borde' => 'border-rose-300 bg-rose-50/50', 'pill' => 'bg-rose-100 text-rose-700', 'texto' => 'text-rose-600'],
        'sin_dato' => ['borde' => 'border-slate-200 bg-white', 'pill' => 'bg-slate-100 text-slate-500', 'texto' => 'text-slate-500'],
    ];
    $num = function ($v) {
        if ($v === null) return '—';
        $t = number_format($v, 2, ',', '.');
        return rtrim(rtrim($t, '0'), ',');
    };
    $pctAvance = $esperados ? round(($esperados - $faltantes) / $esperados * 100) : 100;
    $columnas = match (true) {
        count($celdas) >= 12 => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6',
        count($celdas) >= 4 => 'grid-cols-2 lg:grid-cols-4',
        count($celdas) >= 2 => 'grid-cols-2',
        default => 'grid-cols-1 max-w-xs',
    };
@endphp

<div class="space-y-6">

    {{-- ================= CAPTURA DE PERIODOS ================= --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h4 class="text-sm font-bold text-slate-900">Valores {{ $anio->anio }}</h4>
                <p class="text-xs text-slate-500">
                    @if ($puedeEditar)
                        Escribe el valor y sal del campo: se guarda automáticamente. Deja vacío para borrar.
                    @else
                        Valores registrados por el responsable del área.
                    @endif
                </p>
            </div>
            @if ($esperados > 0)
                <div class="w-full sm:w-56">
                    <div class="flex justify-between text-[11px] font-medium">
                        <span class="text-slate-500">Reportes al día</span>
                        <span class="{{ $faltantes ? 'text-rose-600' : 'text-emerald-600' }}">{{ $esperados - $faltantes }}/{{ $esperados }}</span>
                    </div>
                    <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full {{ $faltantes ? 'bg-amber-500' : 'bg-emerald-500' }}" style="width: {{ $pctAvance }}%"></div>
                    </div>
                </div>
            @endif
        </div>

        <div class="grid gap-3 p-5 {{ $columnas }}">
            @foreach ($celdas as $p => $celda)
                @php
                    $tieneError = $errors->has("valores.$p");
                    $estilo = $estilos[$celda['estado'] ?? 'sin_dato'];
                    $faltante = $celda['vencido'] && $celda['estado'] === null;
                @endphp
                <div wire:key="periodo-{{ $anio->id }}-{{ $p }}"
                    class="relative rounded-xl border p-3 transition {{ $tieneError ? 'border-rose-400 bg-rose-50' : ($faltante ? 'border-dashed border-rose-300 bg-white' : $estilo['borde']) }}">
                    <div class="mb-2 flex items-center justify-between gap-2">
                        <label for="valor-{{ $anio->id }}-{{ $p }}" class="truncate text-[11px] font-semibold uppercase tracking-wide text-slate-500">{{ $celda['label'] }}</label>
                        <span wire:loading wire:target="valores.{{ $p }}" class="text-[10px] text-slate-400"><i class="fas fa-circle-notch fa-spin"></i></span>
                        <span wire:loading.remove wire:target="valores.{{ $p }}">
                            @if ($celda['ratio'] !== null)
                                <span class="rounded-full px-1.5 py-0.5 text-[10px] font-bold {{ $estilo['pill'] }}">{{ number_format($celda['ratio'] * 100, 0) }}%</span>
                            @elseif ($faltante)
                                <span class="text-[10px] font-semibold text-rose-500" title="Periodo cerrado sin reporte"><i class="fas fa-circle-exclamation"></i> Falta</span>
                            @elseif (!$celda['vencido'])
                                <span class="text-[10px] text-slate-300">Pendiente</span>
                            @endif
                        </span>
                    </div>

                    <input id="valor-{{ $anio->id }}-{{ $p }}" type="text" inputmode="decimal" autocomplete="off"
                        wire:model.blur="valores.{{ $p }}"
                        x-on:keydown.enter.prevent="$el.blur()"
                        @disabled(!$puedeEditar)
                        placeholder="—"
                        class="w-full rounded-lg border-slate-200 bg-white/80 px-3 py-2 text-center text-base font-bold tabular-nums text-slate-900 placeholder:text-slate-300 focus:border-indigo-500 focus:ring-indigo-500 disabled:cursor-not-allowed disabled:bg-slate-50">

                    @error("valores.$p")
                        <p class="mt-1 text-[11px] font-medium text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-x-6 gap-y-2 border-t border-slate-100 bg-slate-50/60 px-5 py-3 text-xs">
            <span class="text-slate-500">Meta: <b class="tabular-nums text-slate-800">{{ $num($meta) }}</b></span>
            <span class="text-slate-500">Resultado anual (promedio): <b class="tabular-nums text-slate-800">{{ $num($resultado) }}</b></span>
            <span class="text-slate-500">Cumplimiento:
                <b class="tabular-nums {{ $estilos[$estadoAnual]['texto'] }}">{{ $ratioAnual === null ? '—' : number_format($ratioAnual * 100, 1, ',', '.') . '%' }}</b>
            </span>
            @if ($anio->ultima_revision)
                <span class="text-slate-400 sm:ml-auto"><i class="fas fa-clock"></i> Revisado {{ $anio->ultima_revision->format('d/m/Y H:i') }}</span>
            @endif
        </div>
    </section>

    {{-- ================= GRÁFICA + OBSERVACIÓN ================= --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm xl:col-span-2">
            <livewire:grafica-indicador :anio="$anio" :key="'grafica-' . $anio->id" />
        </section>

        <section class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
            <h4 class="text-sm font-bold text-slate-900">Observación del año</h4>
            <p class="mb-3 text-xs text-slate-500">Contexto, causas de desviación o acciones tomadas.</p>
            <form wire:submit="saveObservacion" class="flex flex-1 flex-col gap-3">
                <textarea wire:model="observacion" rows="6" maxlength="2000" @disabled(!$puedeEditar)
                    placeholder="Sin observaciones registradas."
                    class="w-full flex-1 rounded-xl border-slate-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-slate-50"></textarea>
                @error('observacion') <p class="text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                @if ($puedeEditar)
                    <button type="submit" wire:loading.attr="disabled" wire:target="saveObservacion"
                        class="inline-flex items-center justify-center gap-2 self-end rounded-xl bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800 disabled:opacity-60">
                        <i class="fas fa-floppy-disk" wire:loading.remove wire:target="saveObservacion"></i>
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="saveObservacion"></i>
                        Guardar observación
                    </button>
                @endif
            </form>
        </section>
    </div>

    {{-- ================= REVISIONES ================= --}}
    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <livewire:reviews-indicador :anio="$anio" :key="'reviews-' . $anio->id" />
    </section>
</div>
