@php
    use App\Models\SolicitudDesvinculacion as SD;

    $s = $solicitud;
    [$etapaLabel, $etapaIcono, $etapaColor] = $s->etapa_info;
    $puedeTthh = auth()->user()->can('gestionarTalentoHumano', $s);
    $esPdf = $s->comprobante && str_ends_with(strtolower($s->comprobante), '.pdf');
    $urlComprobante = $s->comprobante ? asset('storage/' . $s->comprobante) : null;
    $faltantes = $equipos->where('destino', 'faltante')->count();
    // El acta se habilita cuando no hay equipos o Sistemas ya registró su disposición
    $puedeActa = $hayDisposicion || $equipos->isEmpty();

    // Avance: [área, completado, detalle]
    $areas = [
        ['Talento Humano', $s->devolver_credencial && $s->devolver_uniforme, ($s->devolver_credencial ? 1 : 0) + ($s->devolver_uniforme ? 1 : 0) . ' de 2 implementos', 'fa-id-card'],
        ['Sistemas', $s->completada, $s->completada ? ($equipos->count() . ' equipo(s) revisado(s)') : 'Pendiente de revisión', 'fa-laptop-code'],
        ['Bodega', $s->descuentos->isNotEmpty(), $s->descuentos->isNotEmpty() ? '$ ' . number_format($totalDescuentos, 2) . ' en descuentos' : 'Sin descuentos', 'fa-warehouse'],
    ];
@endphp

<div class="max-w-6xl mx-auto space-y-5">

    {{-- Encabezado --}}
    <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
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
                    {{ $s->cuadrilla->cua_nombre ?? 'Sin cuadrilla' }} ·
                    Solicitud #{{ $s->id }} del {{ $s->created_at?->format('d/m/Y') }}
                </p>
            </div>
        </div>

        <div class="flex flex-wrap gap-2 shrink-0">
            @can('gestionarSistemas', $s)
                <a href="{{ route('admin.desvinculacion.edit', $s) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg transition">
                    <i class="fas fa-laptop-code text-xs"></i> Gestionar equipos
                </a>
            @endcan
            @can('verBodega', $s)
                <a href="{{ route('admin.desvinculacion.bodega', $s) }}"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition">
                    <i class="fas fa-warehouse text-xs"></i> Bodega
                </a>
            @endcan
            <a href="{{ route('admin.desvinculacion.acta-liberacion', $s) }}"
                @class([
                    'inline-flex items-center gap-1.5 px-3.5 py-2 text-sm font-medium rounded-lg shadow-sm transition',
                    'text-white bg-indigo-600 hover:bg-indigo-700' => $puedeActa,
                    'text-gray-400 bg-gray-100 pointer-events-none' => !$puedeActa,
                ])
                @if (!$puedeActa) aria-disabled="true" title="Disponible cuando Sistemas registre la disposición de equipos" @endif>
                <i class="fas fa-file-word text-xs"></i> Acta de liberación
            </a>
        </div>
    </div>

    {{-- Avance por área --}}
    <div class="grid sm:grid-cols-3 gap-3">
        @foreach ($areas as [$area, $ok, $detalle, $icono])
            <div @class([
                'p-4 rounded-xl border shadow-sm flex items-center gap-3 bg-white',
                'border-emerald-200' => $ok,
                'border-gray-100' => !$ok,
            ])>
                <span @class([
                    'w-10 h-10 rounded-lg flex items-center justify-center shrink-0',
                    'bg-emerald-50 text-emerald-600' => $ok,
                    'bg-gray-100 text-gray-400' => !$ok,
                ])><i class="fas {{ $ok ? 'fa-circle-check' : $icono }}"></i></span>
                <span class="min-w-0">
                    <span class="block text-sm font-semibold text-gray-900">{{ $area }}</span>
                    <span class="block text-xs text-gray-500 truncate">{{ $detalle }}</span>
                </span>
            </div>
        @endforeach
    </div>

    <div class="grid lg:grid-cols-3 gap-5">

        {{-- Columna lateral --}}
        <aside class="space-y-5 lg:order-last">

            {{-- Talento Humano --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Talento Humano</h2>
                    @unless ($puedeTthh)
                        <span class="text-[11px] text-gray-400"><i class="fas fa-lock"></i> Solo lectura</span>
                    @endunless
                </div>
                <div class="space-y-2">
                    @foreach (['devolver_credencial' => ['Credencial', 'fa-id-badge', 'Entregada'], 'devolver_uniforme' => ['Uniformes', 'fa-shirt', 'Entregados']] as $campo => [$label, $icono, $ok])
                        @php $hecho = (bool) $s->{$campo}; @endphp
                        <button type="button" @disabled(!$puedeTthh)
                            wire:click="alternar('{{ $campo }}')" wire:loading.attr="disabled" wire:target="alternar"
                            role="switch" aria-checked="{{ $hecho ? 'true' : 'false' }}"
                            @class([
                                'w-full flex items-center gap-3 px-3.5 py-3 rounded-lg border text-left transition',
                                'border-emerald-200 bg-emerald-50/60' => $hecho,
                                'border-amber-200 bg-amber-50/50' => !$hecho,
                                'hover:shadow-sm' => $puedeTthh,
                                'cursor-default' => !$puedeTthh,
                            ])>
                            <i class="fas {{ $icono }} {{ $hecho ? 'text-emerald-600' : 'text-amber-500' }}"></i>
                            <span class="flex-1 text-sm font-medium text-gray-800">{{ $label }}</span>
                            <span @class(['text-xs font-semibold', 'text-emerald-700' => $hecho, 'text-amber-700' => !$hecho])>
                                {{ $hecho ? $ok : 'Pendiente' }}
                            </span>
                            @if ($puedeTthh)
                                <span @class([
                                    'relative w-9 h-5 rounded-full transition shrink-0',
                                    'bg-emerald-500' => $hecho,
                                    'bg-gray-300' => !$hecho,
                                ])>
                                    <span @class(['absolute top-0.5 w-4 h-4 bg-white rounded-full shadow transition-all', 'left-[18px]' => $hecho, 'left-0.5' => !$hecho])></span>
                                </span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </section>

            {{-- Observaciones --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-2">Observaciones</h2>
                @if ($s->observaciones)
                    <p class="text-sm text-gray-700 whitespace-pre-line">{{ $s->observaciones }}</p>
                @else
                    <p class="text-sm text-gray-400 italic">Sin observaciones.</p>
                @endif
            </section>

            {{-- Bodega --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <div class="flex items-center justify-between mb-2">
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">Descuentos de bodega</h2>
                    <span class="text-sm font-bold tabular-nums {{ $totalDescuentos > 0 ? 'text-rose-700' : 'text-gray-400' }}">$ {{ number_format($totalDescuentos, 2) }}</span>
                </div>
                @forelse ($s->descuentos as $d)
                    <div class="flex justify-between gap-3 py-1.5 text-sm border-t border-gray-50 first:border-0">
                        <span class="text-gray-700 truncate">{{ $d->concepto }}</span>
                        <span class="font-mono text-gray-600 shrink-0">$ {{ number_format((float) $d->valor, 2) }}</span>
                    </div>
                @empty
                    <p class="text-sm text-gray-400 italic">Sin descuentos registrados.</p>
                @endforelse
            </section>

            @can('delete', $s)
                <button type="button" wire:click="eliminar"
                    wire:confirm="¿Eliminar la solicitud #{{ $s->id }}? Se borrarán también su disposición de equipos, descuentos y comprobante. Esta acción no se puede deshacer."
                    class="w-full inline-flex items-center justify-center gap-1.5 px-3 py-2 text-xs font-medium text-red-600 hover:bg-red-50 rounded-lg transition">
                    <i class="fas fa-trash-can"></i> Eliminar solicitud
                </button>
            @endcan
        </aside>

        {{-- Columna principal --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Equipos --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm">
                <header class="px-5 py-4 border-b border-gray-100 flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-gray-900">Equipos</h2>
                        <p class="text-xs text-gray-500">
                            {{ $hayDisposicion ? 'Disposición registrada por Sistemas.' : 'Asignados hoy al colaborador y a su cuadrilla.' }}
                        </p>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <span class="text-xs font-medium px-2 py-1 rounded-md bg-gray-100 text-gray-600 tabular-nums">{{ $equipos->count() }}</span>
                        @if ($faltantes)
                            <span class="text-xs font-medium px-2 py-1 rounded-md bg-rose-50 text-rose-700">{{ $faltantes }} faltante(s)</span>
                        @endif
                    </div>
                </header>

                <ul class="divide-y divide-gray-50">
                    @forelse ($equipos as $equipo)
                        @php [$dLabel, $dIcono, $dColor] = SD::DESTINOS[$equipo->destino ?? ''] ?? ['Pendiente', 'fa-clock', 'bg-amber-50 text-amber-700 ring-amber-200']; @endphp
                        <li wire:key="eq-{{ $equipo->id }}" class="px-5 py-3 flex items-start gap-3">
                            <span class="w-9 h-9 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center shrink-0"><i class="fas fa-laptop text-sm"></i></span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-medium text-gray-900 truncate">{{ $equipo->nombre }} <span class="text-gray-400 font-normal">{{ $equipo->marca }}</span></p>
                                <p class="text-xs font-mono text-gray-500">{{ $equipo->serie ?: 'Sin serie' }}</p>
                                @if (!empty($equipo->observacion_destino) && !in_array($equipo->observacion_destino, ['Entregado', 'Faltante / No Devuelto'], true))
                                    <p class="mt-1 text-xs text-gray-600 bg-gray-50 rounded-md px-2 py-1 inline-flex items-start gap-1.5">
                                        <i class="fas fa-comment-dots text-gray-400 mt-0.5"></i> {{ $equipo->observacion_destino }}
                                    </p>
                                @endif
                            </div>
                            <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-md ring-1 ring-inset {{ $dColor }}">
                                <i class="fas {{ $dIcono }}"></i> {{ $dLabel }}
                            </span>
                        </li>
                    @empty
                        <li class="px-5 py-10 text-center">
                            <div class="w-10 h-10 mx-auto rounded-full bg-emerald-50 text-emerald-500 flex items-center justify-center mb-2"><i class="fas fa-check-double"></i></div>
                            <p class="text-sm text-gray-600">Sin equipos asignados al colaborador ni a su cuadrilla.</p>
                        </li>
                    @endforelse
                </ul>
            </section>

            {{-- Comprobante --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm">
                <header class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-gray-900">Acta firmada</h2>
                    @if ($urlComprobante)
                        <a href="{{ $urlComprobante }}" target="_blank" rel="noopener"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-600 hover:text-indigo-800">
                            <i class="fas fa-up-right-from-square text-[10px]"></i> Abrir
                        </a>
                    @endif
                </header>
                <div class="p-5">
                    @if (!$urlComprobante)
                        <div class="py-8 text-center text-sm text-gray-400">
                            <i class="fas fa-file-circle-xmark text-2xl text-gray-300 mb-2 block"></i>
                            Aún no se ha adjuntado el acta firmada.
                        </div>
                    @elseif ($esPdf)
                        <iframe src="{{ $urlComprobante }}" class="w-full h-96 rounded-lg border border-gray-200" title="Acta firmada"></iframe>
                    @else
                        <a href="{{ $urlComprobante }}" target="_blank" rel="noopener" class="block">
                            <img src="{{ $urlComprobante }}" alt="Acta firmada de {{ $s->user->name ?? '' }}" loading="lazy"
                                class="max-h-96 mx-auto rounded-lg border border-gray-200 hover:opacity-95 transition">
                        </a>
                    @endif
                </div>
            </section>
        </div>
    </div>
</div>
