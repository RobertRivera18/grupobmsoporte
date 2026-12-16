@php
    use App\Models\SolicitudDesvinculacion as SD;

    $s = $solicitud;
    $gestiona = $this->puedeGestionar;
    [$etapaLabel, $etapaIcono, $etapaColor] = $s->etapa_info;
@endphp

<div class="max-w-4xl mx-auto space-y-5">
    @include('admin.partials.swal-listener')

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div class="flex items-start gap-4 min-w-0">
            <span class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0"><i class="fas fa-warehouse"></i></span>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-gray-900">Descuentos de bodega</h1>
                <p class="text-sm text-gray-500 flex items-center gap-2 flex-wrap">
                    <span class="font-medium text-gray-700">{{ $s->user->name ?? 'Colaborador eliminado' }}</span>
                    <span class="font-mono">{{ $s->user->cedula ?? '—' }}</span>
                    · {{ $s->cuadrilla->cua_nombre ?? 'Sin cuadrilla' }}
                    <span class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-md ring-1 ring-inset {{ $etapaColor }}">
                        <i class="fas {{ $etapaIcono }}"></i> {{ $etapaLabel }}
                    </span>
                </p>
            </div>
        </div>
        @can('view', $s)
            <a href="{{ route('admin.desvinculacion.show', $s) }}"
                class="inline-flex items-center gap-1.5 self-start px-3.5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition">
                <i class="fas fa-eye text-xs"></i> Ver detalle
            </a>
        @endcan
    </div>

    {{-- Conceptos --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <header class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Conceptos a descontar</h2>
                <p class="text-xs text-gray-500">
                    {{ $gestiona ? 'Registra cada ítem o valor pendiente del colaborador.' : 'Consulta de los descuentos registrados por Bodega.' }}
                </p>
            </div>
            @unless ($gestiona)
                <span class="text-[11px] text-gray-400 shrink-0"><i class="fas fa-lock"></i> Solo lectura</span>
            @endunless
        </header>

        <div class="hidden sm:grid grid-cols-12 gap-3 px-5 pt-3 text-[11px] font-semibold text-gray-500 uppercase tracking-wide">
            <span class="{{ $gestiona ? 'col-span-8' : 'col-span-9' }}">Concepto</span>
            <span class="col-span-3">Valor</span>
        </div>

        <ul class="px-5 py-2 divide-y divide-gray-50">
            @forelse ($descuentos as $i => $d)
                <li wire:key="desc-{{ $i }}" class="py-2.5 grid grid-cols-12 gap-3 items-start">
                    @if ($gestiona)
                        <div class="col-span-12 sm:col-span-8">
                            <input type="text" wire:model.blur="descuentos.{{ $i }}.concepto" maxlength="255" aria-label="Concepto"
                                placeholder="Ej.: tarjeta de gasolina, cable UTP, herramienta…"
                                @class([
                                    'w-full text-sm rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500',
                                    'border-red-300 bg-red-50/30' => $errors->has("descuentos.$i.concepto"),
                                    'border-gray-200' => !$errors->has("descuentos.$i.concepto"),
                                ])>
                            @error("descuentos.$i.concepto")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-span-10 sm:col-span-3">
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400 text-sm pointer-events-none">$</span>
                                <input type="number" step="0.01" min="0" inputmode="decimal" wire:model.live.debounce.400ms="descuentos.{{ $i }}.valor" aria-label="Valor"
                                    placeholder="0.00"
                                    @class([
                                        'w-full pl-7 text-sm font-mono tabular-nums rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500',
                                        'border-red-300 bg-red-50/30' => $errors->has("descuentos.$i.valor"),
                                        'border-gray-200' => !$errors->has("descuentos.$i.valor"),
                                    ])>
                            </div>
                            @error("descuentos.$i.valor")<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div class="col-span-2 sm:col-span-1 flex justify-end">
                            <button type="button" wire:click="eliminarFila({{ $i }})" title="Quitar concepto" aria-label="Quitar concepto"
                                class="w-9 h-9 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition">
                                <i class="fas fa-trash-can text-xs"></i>
                            </button>
                        </div>
                    @else
                        <span class="col-span-9 text-sm text-gray-800">{{ $d['concepto'] ?: '—' }}</span>
                        <span class="col-span-3 text-sm font-mono tabular-nums text-gray-700">$ {{ number_format((float) ($d['valor'] ?: 0), 2) }}</span>
                    @endif
                </li>
            @empty
                <li class="py-10 text-center">
                    <div class="w-10 h-10 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-2"><i class="fas fa-receipt"></i></div>
                    <p class="text-sm text-gray-600">No hay descuentos registrados.</p>
                    @if ($gestiona)
                        <p class="text-xs text-gray-400 mt-0.5">Si el colaborador no tiene valores pendientes, puedes generar el acta directamente.</p>
                    @endif
                </li>
            @endforelse
        </ul>

        @if ($gestiona)
            <div class="px-5 pb-4">
                <button type="button" wire:click="agregarFila"
                    class="w-full inline-flex items-center justify-center gap-1.5 py-2 text-sm font-medium text-indigo-600 border border-dashed border-indigo-200 hover:bg-indigo-50 rounded-lg transition">
                    <i class="fas fa-plus text-xs"></i> Agregar concepto
                </button>
            </div>
        @endif

        {{-- Total y acciones --}}
        <footer class="px-5 py-4 border-t border-gray-100 bg-gray-50/60 rounded-b-xl flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-baseline gap-2">
                <span class="text-sm text-gray-500">Total a descontar</span>
                <span class="text-2xl font-bold tabular-nums {{ $this->total > 0 ? 'text-rose-700' : 'text-gray-400' }}">$ {{ number_format($this->total, 2) }}</span>
            </div>
            <div class="flex flex-wrap gap-2 sm:justify-end">
                @if ($gestiona)
                    <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg disabled:opacity-50">
                        <i class="fas fa-floppy-disk text-xs" wire:loading.remove wire:target="guardar"></i>
                        <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="guardar"></i>
                        Guardar
                    </button>
                @endif
                <button type="button" wire:click="generarActaLiberacion" wire:loading.attr="disabled" wire:target="generarActaLiberacion"
                    title="{{ $gestiona ? 'Guarda los descuentos y genera el acta' : 'Genera el acta con los descuentos guardados' }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm disabled:opacity-50">
                    <i class="fas fa-file-word text-xs" wire:loading.remove wire:target="generarActaLiberacion"></i>
                    <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="generarActaLiberacion"></i>
                    {{ $gestiona ? 'Guardar y generar acta' : 'Generar acta' }}
                </button>
            </div>
        </footer>
    </section>
</div>
