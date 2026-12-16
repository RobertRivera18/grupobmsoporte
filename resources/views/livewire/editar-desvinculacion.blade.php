@php
    use App\Models\SolicitudDesvinculacion as SD;

    $s = $this->solicitud;
    $equipos = $this->equiposAsignados;
    $total = $equipos->count();
    $clasificados = $this->clasificados;
    [$etapaLabel, $etapaIcono, $etapaColor] = $s->etapa_info;
    $esPdf = $s->comprobante && str_ends_with(strtolower($s->comprobante), '.pdf');
@endphp

<div class="max-w-5xl mx-auto space-y-5 pb-24">

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div class="flex items-start gap-4 min-w-0">
            <span class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm font-bold shrink-0">{{ SD::iniciales($s->user->name ?? null) }}</span>
            <div class="min-w-0">
                <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-2 flex-wrap">
                    {{ $s->user->name ?? 'Colaborador eliminado' }}
                    <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-md ring-1 ring-inset {{ $etapaColor }}">
                        <i class="fas {{ $etapaIcono }}"></i> {{ $etapaLabel }}
                    </span>
                </h1>
                <p class="text-sm text-gray-500">
                    <span class="font-mono">{{ $s->user->cedula ?? '—' }}</span> ·
                    {{ $s->cuadrilla ? 'Cuadrilla ' . $s->cuadrilla->cua_nombre : 'Usuario administrativo' }} ·
                    Solicitud #{{ $s->id }}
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

    {{-- Contexto de Talento Humano --}}
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="text-gray-500 font-medium">Talento Humano:</span>
        @foreach (['devolver_credencial' => 'Credencial', 'devolver_uniforme' => 'Uniformes'] as $campo => $label)
            <span @class([
                'inline-flex items-center gap-1 font-medium px-2 py-1 rounded-md ring-1 ring-inset',
                'bg-emerald-50 text-emerald-700 ring-emerald-200' => $s->{$campo},
                'bg-gray-50 text-gray-500 ring-gray-200' => !$s->{$campo},
            ])>
                <i class="fas {{ $s->{$campo} ? 'fa-circle-check' : 'fa-clock' }}"></i>
                {{ $label }} {{ $s->{$campo} ? 'entregado(s)' : 'pendiente' }}
            </span>
        @endforeach
    </div>

    {{-- Equipos --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm">
        <header class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-semibold text-gray-900">Disposición de equipos</h2>
                <p class="text-xs text-gray-500">Indica si cada equipo vuelve a bodega o no se devuelve. Añade una nota si hay daños o cobros.</p>
            </div>
            @if ($total)
                <div class="flex items-center gap-2 shrink-0">
                    <span class="text-xs text-gray-400">Marcar todos:</span>
                    <button type="button" wire:click="marcarTodosComo('entregado')"
                        class="px-2.5 py-1.5 text-xs font-medium text-emerald-700 bg-emerald-50 hover:bg-emerald-100 rounded-lg transition">
                        <i class="fas fa-circle-check text-[10px]"></i> Devueltos
                    </button>
                    <button type="button" wire:click="marcarTodosComo('faltante')"
                        class="px-2.5 py-1.5 text-xs font-medium text-rose-700 bg-rose-50 hover:bg-rose-100 rounded-lg transition">
                        <i class="fas fa-circle-exclamation text-[10px]"></i> No devueltos
                    </button>
                </div>
            @endif
        </header>

        @if ($total)
            {{-- Progreso --}}
            <div class="px-5 pt-4">
                <div class="flex items-center justify-between text-xs mb-1.5">
                    <span class="text-gray-500">Clasificados</span>
                    <span class="font-semibold tabular-nums {{ $clasificados === $total ? 'text-emerald-600' : 'text-gray-700' }}">{{ $clasificados }} / {{ $total }}</span>
                </div>
                <div class="h-1.5 rounded-full bg-gray-100 overflow-hidden">
                    <div class="h-full rounded-full transition-all {{ $clasificados === $total ? 'bg-emerald-500' : 'bg-indigo-500' }}"
                        style="width: {{ $total ? round($clasificados / $total * 100) : 0 }}%"></div>
                </div>
            </div>

            <ul class="p-5 space-y-3">
                @foreach ($equipos as $equipo)
                    @php $destino = $destinoEquipos[$equipo->id] ?? null; @endphp
                    <li wire:key="disp-{{ $equipo->id }}" @class([
                        'rounded-xl border p-4 transition',
                        'border-amber-200 bg-amber-50/30' => !$destino,
                        'border-emerald-200 bg-emerald-50/20' => $destino === 'entregado',
                        'border-rose-200 bg-rose-50/20' => $destino === 'faltante',
                    ])>
                        <div class="flex flex-col md:flex-row md:items-center gap-3">
                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                <span class="w-9 h-9 rounded-lg bg-white border border-gray-200 text-slate-500 flex items-center justify-center shrink-0"><i class="fas fa-laptop text-sm"></i></span>
                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-gray-900 truncate">{{ $equipo->nombre }} <span class="text-gray-400 font-normal">{{ collect([$equipo->marca, $equipo->modelo])->filter()->join(' ') }}</span></p>
                                    <p class="text-xs font-mono text-gray-500">{{ $equipo->serie ?: 'Sin serie' }}</p>
                                </div>
                            </div>
                            <div class="grid grid-cols-2 gap-2 md:w-72 shrink-0" role="radiogroup" aria-label="Destino de {{ $equipo->nombre }}">
                                @foreach (SD::DESTINOS as $clave => [$label, $icono])
                                    @php $activo = $destino === $clave; @endphp
                                    <label @class([
                                        'flex items-center justify-center gap-1.5 px-2 py-2 rounded-lg border text-xs font-medium cursor-pointer select-none transition',
                                        'bg-emerald-600 text-white border-emerald-600 shadow-sm' => $activo && $clave === 'entregado',
                                        'bg-rose-600 text-white border-rose-600 shadow-sm' => $activo && $clave === 'faltante',
                                        'bg-white text-gray-700 border-gray-200 hover:bg-gray-50' => !$activo,
                                    ])>
                                        <input type="radio" value="{{ $clave }}" wire:model.live="destinoEquipos.{{ $equipo->id }}" class="sr-only">
                                        <i class="fas {{ $icono }} text-[11px]"></i> {{ $clave === 'entregado' ? 'Devuelto' : 'No devuelve' }}
                                    </label>
                                @endforeach
                            </div>
                        </div>
                        <input type="text" wire:model.blur="observacionesEquipos.{{ $equipo->id }}" maxlength="500"
                            placeholder="Nota opcional (ej.: pantalla rota, cobro por pérdida…)"
                            class="mt-3 w-full text-xs bg-white border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                        @error('observacionesEquipos.' . $equipo->id)
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </li>
                @endforeach
            </ul>
        @else
            <div class="p-10 text-center">
                <div class="w-12 h-12 mx-auto rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center mb-3"><i class="fas fa-check-double"></i></div>
                <p class="text-sm font-semibold text-gray-900">Sin equipos asignados</p>
                <p class="text-xs text-gray-500 mt-1">El colaborador y su cuadrilla no tienen equipos pendientes. Puedes completar la revisión directamente.</p>
            </div>
        @endif
    </section>

    {{-- Observaciones generales --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
        <label for="obs-generales" class="block text-sm font-semibold text-gray-900 mb-1">Observaciones generales</label>
        <p class="text-xs text-gray-500 mb-2">Incluye las notas registradas al crear la solicitud.</p>
        <textarea id="obs-generales" wire:model.blur="observaciones" rows="3" maxlength="2000"
            class="w-full text-sm border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"></textarea>
        @error('observaciones')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror
    </section>

    {{-- Acta firmada --}}
    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4" x-data="{ arrastrando: false }">
        <div>
            <h2 class="text-sm font-semibold text-gray-900">Acta firmada</h2>
            <p class="text-xs text-gray-500">Sube la foto o el PDF del acta firmada por el colaborador.</p>
        </div>

        @if ($s->comprobante)
            <div class="flex items-center gap-3 p-3 rounded-lg bg-emerald-50/60 border border-emerald-200">
                <i class="fas {{ $esPdf ? 'fa-file-pdf' : 'fa-file-image' }} text-emerald-600 text-lg"></i>
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-emerald-900">Acta cargada</p>
                    <a href="{{ asset('storage/' . $s->comprobante) }}" target="_blank" rel="noopener" class="text-xs text-indigo-600 hover:underline">Ver documento</a>
                </div>
                <span class="text-[11px] text-gray-500">Subir otro archivo lo reemplaza</span>
            </div>
        @endif

        <label x-on:dragover.prevent="arrastrando = true" x-on:dragleave.prevent="arrastrando = false" x-on:drop="arrastrando = false"
            x-bind:class="arrastrando ? 'border-indigo-400 bg-indigo-50' : 'border-gray-300 bg-gray-50 hover:bg-gray-100'"
            class="relative flex flex-col items-center justify-center gap-1.5 px-4 py-7 border-2 border-dashed rounded-xl cursor-pointer transition text-center">
            <i class="fas fa-cloud-arrow-up text-2xl text-gray-400"></i>
            <span class="text-sm text-gray-700">Arrastra el archivo o <b class="text-indigo-600">selecciónalo</b></span>
            <span class="text-xs text-gray-400">JPG, PNG, WEBP o PDF · máx. 8 MB</span>
            <input type="file" wire:model="comprobante" accept="image/jpeg,image/png,image/webp,application/pdf" class="absolute inset-0 opacity-0 cursor-pointer">
        </label>

        <div wire:loading wire:target="comprobante" class="text-xs text-indigo-600"><i class="fas fa-circle-notch fa-spin"></i> Cargando archivo…</div>
        @error('comprobante')
            <p class="text-xs text-red-600"><i class="fas fa-circle-exclamation"></i> {{ $message }}</p>
        @enderror

        @if ($comprobante && !$errors->has('comprobante'))
            <div class="flex items-center gap-3 p-3 rounded-lg border border-gray-200">
                @if (str_starts_with((string) $comprobante->getMimeType(), 'image/'))
                    <img src="{{ $comprobante->temporaryUrl() }}" alt="" class="w-12 h-12 object-cover rounded-md border">
                @else
                    <span class="w-12 h-12 rounded-md bg-red-50 text-red-500 flex items-center justify-center"><i class="fas fa-file-pdf text-lg"></i></span>
                @endif
                <div class="flex-1 min-w-0">
                    <p class="text-sm font-medium text-gray-800 truncate">{{ $comprobante->getClientOriginalName() }}</p>
                    <p class="text-xs text-gray-500">Listo para guardar</p>
                </div>
                <button type="button" wire:click="$set('comprobante', null)" class="text-xs text-gray-500 hover:text-red-600 px-2">Quitar</button>
                <button type="button" wire:click="guardarComprobante" wire:loading.attr="disabled" wire:target="guardarComprobante"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 text-xs font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg disabled:opacity-50">
                    <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="guardarComprobante"></i> Guardar
                </button>
            </div>
        @endif
    </section>

    {{-- Barra de acciones fija --}}
    <div class="fixed bottom-0 inset-x-0 z-20 sm:left-64 bg-white/95 backdrop-blur border-t border-gray-200 shadow-[0_-4px_12px_rgba(0,0,0,0.04)]">
        <div class="max-w-5xl mx-auto px-4 py-3 flex flex-col sm:flex-row items-center justify-between gap-3">
            <div class="text-xs">
                @if (!$total)
                    <span class="text-emerald-700"><i class="fas fa-circle-check"></i> Sin equipos que clasificar.</span>
                @elseif ($clasificados < $total)
                    <span class="text-amber-700"><i class="fas fa-triangle-exclamation"></i> Faltan {{ $total - $clasificados }} equipo(s) por clasificar.</span>
                @else
                    <span class="text-emerald-700"><i class="fas fa-circle-check"></i> Todos los equipos están clasificados.</span>
                @endif
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 w-full sm:w-auto">
                @if ($total)
                    <button type="button" wire:click="generarActaDescargo" wire:loading.attr="disabled" wire:target="generarActaDescargo"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg disabled:opacity-50">
                        <i class="fas fa-file-word text-blue-600" wire:loading.remove wire:target="generarActaDescargo"></i>
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="generarActaDescargo"></i>
                        Acta de descargo
                    </button>
                @endif

                @php $actaLista = $s->equiposDetalle->isNotEmpty() || !$total; @endphp
                <a href="{{ route('admin.desvinculacion.acta-liberacion', $s) }}"
                    @class([
                        'inline-flex items-center gap-1.5 px-3.5 py-2 text-xs font-medium rounded-lg border transition',
                        'text-gray-700 bg-white border-gray-200 hover:bg-gray-50' => $actaLista,
                        'text-gray-400 bg-gray-50 border-gray-100 pointer-events-none' => !$actaLista,
                    ])
                    @if (!$actaLista) aria-disabled="true" title="Guarda la disposición primero" @endif>
                    <i class="fas fa-file-word text-indigo-600"></i> Acta de liberación
                </a>

                @if ($total)
                    <button type="button" wire:click="guardarDisposicion" wire:loading.attr="disabled" wire:target="guardarDisposicion"
                        @disabled($clasificados < $total)
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                        <i class="fas fa-floppy-disk" wire:loading.remove wire:target="guardarDisposicion"></i>
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="guardarDisposicion"></i>
                        Guardar y completar
                    </button>
                @elseif (!$s->completada)
                    <button type="button" wire:click="completarSinEquipos" wire:loading.attr="disabled"
                        wire:confirm="¿Completar la revisión de Sistemas sin equipos?"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm disabled:opacity-50">
                        <i class="fas fa-check-double"></i> Completar sin equipos
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
