@php
    use App\Models\SalidaEquipo;

    $s = $salidaequipo;
    [$label, $icono, $color] = SalidaEquipo::ESTADOS[$s->estado] ?? [ucfirst($s->estado), 'fa-circle', 'bg-gray-100 text-gray-600 ring-gray-200'];
    $rechazada = $s->estado === SalidaEquipo::RECHAZADO;

    $pasos = [
        ['Solicitada', $s->created_at, true, 'fa-paper-plane'],
        [$rechazada ? 'Rechazada' : 'Aprobada', $s->fecha_aprobacion, (bool) $s->fecha_aprobacion, $rechazada ? 'fa-xmark' : 'fa-check'],
    ];
    if (!$rechazada) {
        $pasos[] = ['Salida del equipo', $s->fecha_entrega, (bool) $s->fecha_entrega, 'fa-right-from-bracket'];
        $pasos[] = ['Devuelto', $s->fecha_devolucion, (bool) $s->fecha_devolucion, 'fa-rotate-left'];
    }
    $dias = $s->fecha_salida_solicitada && $s->fecha_retorno_estimada
        ? (int) $s->fecha_salida_solicitada->copy()->startOfDay()->diffInDays($s->fecha_retorno_estimada->copy()->startOfDay()) + 1
        : null;
@endphp

<div class="max-w-5xl mx-auto space-y-5">

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3">
        <div>
            <a href="{{ route('admin.salidas.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-indigo-600 mb-1">
                <i class="fas fa-arrow-left text-[10px]"></i> Solicitudes
            </a>
            <h1 class="text-2xl font-bold text-gray-900 flex items-center gap-3 flex-wrap">
                Solicitud #{{ $s->id }}
                <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-md ring-1 ring-inset {{ $color }}">
                    <i class="fas {{ $icono }}"></i> {{ $label }}
                </span>
                @if ($s->vencida)
                    <span class="inline-flex items-center gap-1 text-xs font-medium px-2 py-1 rounded-md bg-red-50 text-red-700 ring-1 ring-inset ring-red-200">
                        <i class="fas fa-triangle-exclamation"></i> Retorno vencido
                    </span>
                @endif
            </h1>
            <p class="text-sm text-gray-500">Creada el {{ $s->created_at?->format('d/m/Y \a \l\a\s H:i') }}</p>
        </div>

        <div class="flex flex-wrap gap-2">
            @unless ($rechazada)
                <a href="{{ route('admin.salidas.acta', $s) }}"
                    title="{{ $s->autorizada ? 'Acta con la firma de TIC' : 'La firma de TIC se incluye cuando la solicitud es aprobada' }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">
                    <i class="fas fa-file-word text-blue-600"></i> Descargar acta
                </a>
            @endunless

            {{-- Acciones del revisor según el estado --}}
            @if ($esRevisor)
                @if ($s->puedePasarA(SalidaEquipo::RECHAZADO))
                    <button type="button" wire:click="abrirModalRechazo" wire:loading.attr="disabled"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-red-700 bg-white border border-red-200 hover:bg-red-50 rounded-lg disabled:opacity-50">
                        <i class="fas fa-xmark"></i> Rechazar
                    </button>
                @endif
                @if ($s->puedePasarA(SalidaEquipo::APROBADO))
                    <button type="button" wire:click="aprobar" wire:loading.attr="disabled"
                        wire:confirm="¿Aprobar la salida de {{ $s->equipo->nombre ?? 'este equipo' }}?"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-emerald-600 hover:bg-emerald-700 rounded-lg shadow-sm disabled:opacity-50">
                        <i class="fas fa-check" wire:loading.remove wire:target="aprobar"></i>
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="aprobar"></i>
                        Aprobar
                    </button>
                @endif
                @if ($s->puedePasarA(SalidaEquipo::ENTREGADO))
                    <button type="button" wire:click="marcarEntregado" wire:loading.attr="disabled"
                        wire:confirm="¿Registrar que el equipo salió hoy?"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-sky-600 hover:bg-sky-700 rounded-lg shadow-sm disabled:opacity-50">
                        <i class="fas fa-right-from-bracket" wire:loading.remove wire:target="marcarEntregado"></i>
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="marcarEntregado"></i>
                        Registrar salida
                    </button>
                @endif
                @if ($s->puedePasarA(SalidaEquipo::DEVUELTO))
                    <button type="button" wire:click="marcarDevuelto" wire:loading.attr="disabled"
                        wire:confirm="¿Registrar que el equipo fue devuelto?"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm disabled:opacity-50">
                        <i class="fas fa-rotate-left" wire:loading.remove wire:target="marcarDevuelto"></i>
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="marcarDevuelto"></i>
                        Registrar devolución
                    </button>
                @endif
            @endif
        </div>
    </div>

    <div class="grid lg:grid-cols-3 gap-5">

        {{-- Columna principal --}}
        <div class="lg:col-span-2 space-y-5">

            {{-- Equipo --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Equipo</h2>
                <div class="flex items-start gap-4">
                    <span class="w-12 h-12 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center shrink-0"><i class="fas fa-laptop text-lg"></i></span>
                    <dl class="grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-3 flex-1 text-sm">
                        <div class="col-span-2 sm:col-span-3">
                            <dt class="sr-only">Nombre</dt>
                            <dd class="text-base font-semibold text-gray-900">{{ $s->equipo->nombre ?? 'Equipo eliminado' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Marca</dt>
                            <dd class="text-gray-800">{{ $s->equipo->marca ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Modelo</dt>
                            <dd class="text-gray-800">{{ $s->equipo->modelo ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Serie</dt>
                            <dd class="text-gray-800 font-mono">{{ $s->equipo->serie ?? '—' }}</dd>
                        </div>
                    </dl>
                </div>
            </section>

            {{-- Periodo y motivo --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-4">
                <div class="grid sm:grid-cols-3 gap-3">
                    <div class="rounded-lg bg-gray-50 px-4 py-3">
                        <p class="text-xs text-gray-500">Salida</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $s->fecha_salida_solicitada?->format('d/m/Y') ?? '—' }}</p>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-4 py-3">
                        <p class="text-xs text-gray-500">Retorno estimado</p>
                        <p @class(['text-sm font-semibold', 'text-red-600' => $s->vencida, 'text-gray-900' => !$s->vencida])>
                            {{ $s->fecha_retorno_estimada?->format('d/m/Y') ?? 'Sin fecha' }}
                        </p>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-4 py-3">
                        <p class="text-xs text-gray-500">Duración</p>
                        <p class="text-sm font-semibold text-gray-900">{{ $s->indefinida ? 'Tiempo indefinido' : ($dias ? $dias . ' día(s)' : '—') }}</p>
                    </div>
                </div>
                <div>
                    <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-1.5">Motivo de la salida</h2>
                    <p class="text-sm text-gray-700 whitespace-pre-line bg-gray-50 rounded-lg px-4 py-3">{{ $s->motivo }}</p>
                </div>
                @if ($rechazada && $s->motivo_rechazo)
                    <div>
                        <h2 class="text-xs font-semibold text-red-600 uppercase tracking-wide mb-1.5">Motivo del rechazo</h2>
                        <p class="text-sm text-red-700 whitespace-pre-line bg-red-50 border border-red-100 rounded-lg px-4 py-3">{{ $s->motivo_rechazo }}</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Columna lateral --}}
        <aside class="space-y-5">

            {{-- Solicitante --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-3">Solicitante</h2>
                <div class="flex items-center gap-3">
                    <span class="w-10 h-10 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold uppercase shrink-0">
                        {{ collect(preg_split('/\s+/', trim($s->user->name ?? '?')))->take(2)->map(fn($p) => mb_substr($p, 0, 1))->implode('') }}
                    </span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-gray-900 truncate">{{ $s->user->name ?? '—' }}</p>
                        <p class="text-xs text-gray-500 truncate">{{ $s->user->email ?? '' }}</p>
                        @if ($s->user?->cedula)
                            <p class="text-[11px] font-mono text-gray-400">{{ $s->user->cedula }}</p>
                        @endif
                    </div>
                </div>
            </section>

            {{-- Seguimiento --}}
            <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                <h2 class="text-xs font-semibold text-gray-500 uppercase tracking-wide mb-4">Seguimiento</h2>
                <ol class="relative">
                    @foreach ($pasos as [$titulo, $fecha, $hecho, $ico])
                        <li class="relative flex gap-3 pb-5 last:pb-0">
                            @unless ($loop->last)
                                <span @class([
                                    'absolute left-[13px] top-7 bottom-0 w-px',
                                    'bg-indigo-200' => $hecho,
                                    'bg-gray-200' => !$hecho,
                                ])></span>
                            @endunless
                            <span @class([
                                'relative z-10 w-7 h-7 rounded-full flex items-center justify-center text-[11px] shrink-0',
                                'bg-red-600 text-white' => $hecho && $rechazada && $loop->index === 1,
                                'bg-indigo-600 text-white' => $hecho && !($rechazada && $loop->index === 1),
                                'bg-white border-2 border-gray-200 text-gray-300' => !$hecho,
                            ])><i class="fas {{ $ico }}"></i></span>
                            <div class="pt-0.5">
                                <p @class(['text-sm font-medium', 'text-gray-900' => $hecho, 'text-gray-400' => !$hecho])>{{ $titulo }}</p>
                                <p class="text-xs text-gray-500">
                                    {{ $fecha?->format('d/m/Y H:i') ?? 'Pendiente' }}
                                    @if ($loop->index === 1 && $s->aprobador)
                                        <span class="block text-gray-400">por {{ $s->aprobador->name }}</span>
                                    @endif
                                </p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>

    {{-- ================= Modal rechazo ================= --}}
    <x-dialog-modal wire:model="mostrarModalRechazo" maxWidth="lg">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-circle-xmark text-red-500"></i> Rechazar solicitud #{{ $s->id }}</span>
            <span class="block text-xs font-normal text-gray-500 mt-0.5">El solicitante verá este motivo.</span>
        </x-slot>

        <x-slot name="content">
            <form id="form-rechazo" wire:submit="confirmarRechazo">
                <label for="motivo_rechazo" class="block text-xs font-medium text-gray-600 mb-1">Motivo del rechazo</label>
                <textarea id="motivo_rechazo" wire:model="motivo_rechazo" rows="4" maxlength="1000" autofocus
                    placeholder="Ej.: El equipo es requerido en la oficina durante esas fechas…"
                    @class([
                        'w-full text-sm rounded-lg focus:ring-2 focus:ring-red-500/20 focus:border-red-400',
                        'border-red-300' => $errors->has('motivo_rechazo'),
                        'border-gray-200' => !$errors->has('motivo_rechazo'),
                    ])></textarea>
                @error('motivo_rechazo')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </form>
        </x-slot>

        <x-slot name="footer">
            <div class="flex gap-2">
                <button type="button" x-on:click="$wire.mostrarModalRechazo = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cancelar</button>
                <button type="submit" form="form-rechazo" wire:loading.attr="disabled" wire:target="confirmarRechazo"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-red-600 hover:bg-red-700 rounded-lg disabled:opacity-50">
                    <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="confirmarRechazo"></i>
                    Confirmar rechazo
                </button>
            </div>
        </x-slot>
    </x-dialog-modal>
</div>
