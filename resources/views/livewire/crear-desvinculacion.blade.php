@php use App\Models\SolicitudDesvinculacion as SD; @endphp

<div class="max-w-3xl mx-auto space-y-5">

    {{-- Encabezado --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Nueva solicitud de desvinculación</h1>
        <p class="text-sm text-gray-500">Busca al colaborador, revisa su información y envía la solicitud. Sistemas recibirá una notificación para revisar los equipos.</p>
    </div>

    <div class="bg-white rounded-xl border border-gray-100 shadow-sm divide-y divide-gray-100">

        {{-- Paso 1: colaborador --}}
        <section class="px-5 py-5">
            <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 mb-3">
                <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] flex items-center justify-center">1</span>
                Colaborador
            </h2>

            @if (!$this->colaborador)
                <div class="relative" x-data="{ abierto: true }" x-on:click.outside="abierto = false">
                    <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
                    <input type="search" wire:model.live.debounce.300ms="search" x-on:focus="abierto = true" x-on:keydown.escape="abierto = false"
                        autofocus autocomplete="off" aria-label="Buscar colaborador"
                        class="w-full pl-9 pr-8 py-2.5 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"
                        placeholder="Nombre o cédula del colaborador…">
                    <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 pr-3 flex items-center text-indigo-500">
                        <i class="fas fa-circle-notch fa-spin text-xs"></i>
                    </span>

                    @if (mb_strlen(trim($search)) >= $minBusqueda)
                        <ul x-show="abierto" x-transition.opacity
                            class="absolute z-30 mt-1 w-full bg-white border border-gray-200 rounded-lg shadow-lg max-h-72 overflow-auto divide-y divide-gray-50">
                            @forelse ($this->colaboradores as $u)
                                <li wire:key="busq-{{ $u->id }}">
                                    <button type="button" wire:click="seleccionarColaborador({{ $u->id }})"
                                        class="w-full flex items-center gap-3 px-3 py-2.5 text-left hover:bg-indigo-50/60 focus:bg-indigo-50 focus:outline-none transition">
                                        <span class="w-8 h-8 rounded-full bg-gray-100 text-gray-600 flex items-center justify-center text-[11px] font-bold shrink-0">{{ SD::iniciales($u->name) }}</span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block text-sm text-gray-900 truncate">{{ $u->name }}</span>
                                            <span class="block text-xs font-mono text-gray-500">{{ $u->cedula ?: 'Sin cédula' }}</span>
                                        </span>
                                        @if ($u->tiene_abierta)
                                            <span class="shrink-0 text-[10px] font-medium px-1.5 py-0.5 rounded bg-amber-100 text-amber-700">Ya en proceso</span>
                                        @endif
                                    </button>
                                </li>
                            @empty
                                <li class="px-3 py-6 text-center text-sm text-gray-500">Ningún colaborador activo coincide.</li>
                            @endforelse
                        </ul>
                    @elseif (trim($search) !== '')
                        <p class="mt-1.5 text-xs text-gray-400">Escribe al menos {{ $minBusqueda }} caracteres.</p>
                    @endif
                </div>
            @else
                @php
                    $col = $this->colaborador;
                    $cua = $this->cuadrilla;
                    $nEquipos = $col->equipos_count + ($cua->equipos_activos_count ?? 0);
                @endphp
                <div class="flex items-start gap-4">
                    <span class="w-12 h-12 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-sm font-bold shrink-0">{{ SD::iniciales($col->name) }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-base font-semibold text-gray-900">{{ $col->name }}</p>
                        <p class="text-xs text-gray-500"><span class="font-mono">{{ $col->cedula ?: 'Sin cédula' }}</span> · {{ $col->email }}</p>
                    </div>
                    <button type="button" wire:click="limpiarColaborador"
                        class="shrink-0 inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-red-600 px-2 py-1 rounded-md hover:bg-red-50 transition">
                        <i class="fas fa-arrow-rotate-left text-[10px]"></i> Cambiar
                    </button>
                </div>

                <dl class="mt-4 grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="rounded-lg bg-gray-50 px-3.5 py-2.5">
                        <dt class="text-[11px] font-medium text-gray-500">Cuadrilla activa</dt>
                        <dd class="text-sm font-medium text-gray-900 truncate">{{ $cua->cua_nombre ?? 'Sin cuadrilla' }}</dd>
                    </div>
                    <div class="rounded-lg bg-gray-50 px-3.5 py-2.5">
                        <dt class="text-[11px] font-medium text-gray-500">Compañero(s)</dt>
                        <dd class="text-sm font-medium text-gray-900 truncate">{{ $cua?->usersActivos->pluck('name')->join(', ') ?: 'Ninguno' }}</dd>
                    </div>
                    <div @class(['rounded-lg px-3.5 py-2.5', 'bg-amber-50' => $nEquipos, 'bg-gray-50' => !$nEquipos])>
                        <dt class="text-[11px] font-medium text-gray-500">Equipos por revisar</dt>
                        <dd @class(['text-sm font-semibold', 'text-amber-700' => $nEquipos, 'text-gray-900' => !$nEquipos])>
                            {{ $nEquipos ?: 'Ninguno' }}
                            @if ($nEquipos)<span class="font-normal text-xs text-gray-500">({{ $col->equipos_count }} propios{{ $cua ? ', ' . $cua->equipos_activos_count . ' de cuadrilla' : '' }})</span>@endif
                        </dd>
                    </div>
                </dl>

                @if ($this->solicitudAbierta)
                    <div class="mt-4 flex items-start gap-3 p-3 rounded-lg bg-amber-50 border border-amber-200 text-sm text-amber-800">
                        <i class="fas fa-triangle-exclamation mt-0.5"></i>
                        <div>
                            Este colaborador ya tiene la <b>solicitud #{{ $this->solicitudAbierta->id }}</b> en proceso
                            (creada {{ $this->solicitudAbierta->created_at?->diffForHumans() }}).
                            @can('view', $this->solicitudAbierta)
                                <a href="{{ route('admin.desvinculacion.show', $this->solicitudAbierta->id) }}" class="font-medium underline">Ver solicitud</a>
                            @endcan
                        </div>
                    </div>
                @endif
            @endif
        </section>

        @if ($this->colaborador && !$this->solicitudAbierta)
            {{-- Paso 2: Talento Humano --}}
            <section class="px-5 py-5">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 mb-1">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] flex items-center justify-center">2</span>
                    Talento Humano
                </h2>
                @if ($this->puedeGestionarTthh)
                    <p class="text-xs text-gray-500 mb-3">Marca lo que el colaborador ya devolvió. Podrás actualizarlo después desde el detalle.</p>
                    <div class="grid sm:grid-cols-2 gap-3">
                        @foreach (['devolverCredencial' => ['Credencial devuelta', 'fa-id-badge'], 'devolverUniforme' => ['Uniformes devueltos', 'fa-shirt']] as $prop => [$label, $icono])
                            <label @class([
                                'flex items-center gap-3 p-3.5 rounded-xl border cursor-pointer select-none transition',
                                'border-emerald-300 bg-emerald-50/60' => $this->{$prop},
                                'border-gray-200 hover:border-gray-300' => !$this->{$prop},
                            ])>
                                <input type="checkbox" wire:model.live="{{ $prop }}" class="w-4 h-4 rounded border-gray-300 text-emerald-600 focus:ring-emerald-500">
                                <i class="fas {{ $icono }} {{ $this->{$prop} ? 'text-emerald-600' : 'text-gray-400' }}"></i>
                                <span class="text-sm font-medium text-gray-800">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                @else
                    <p class="text-xs text-gray-500"><i class="fas fa-lock text-gray-400"></i> Talento Humano registrará la devolución de credencial y uniformes.</p>
                @endif
            </section>

            {{-- Paso 3: observaciones --}}
            <section class="px-5 py-5" x-data="{ largo: @js(mb_strlen($observaciones)) }">
                <h2 class="flex items-center gap-2 text-sm font-semibold text-gray-900 mb-3">
                    <span class="w-5 h-5 rounded-full bg-indigo-600 text-white text-[11px] flex items-center justify-center">3</span>
                    Observaciones <span class="font-normal text-gray-400">(opcional)</span>
                </h2>
                <textarea wire:model="observaciones" rows="3" maxlength="2000" x-on:input="largo = $event.target.value.length"
                    placeholder="Motivo de la salida, fecha efectiva, novedades…"
                    class="w-full text-sm border-gray-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500"></textarea>
                <div class="mt-1 flex justify-between text-xs">
                    <span class="text-red-600">@error('observaciones'){{ $message }}@enderror</span>
                    <span class="text-gray-400 tabular-nums" x-text="largo + ' / 2000'"></span>
                </div>
            </section>
        @endif

        {{-- Acciones --}}
        <div class="px-5 py-4 bg-gray-50/60 rounded-b-xl flex items-center justify-end gap-2">
            <a href="{{ route('admin.desvinculacion.index') }}"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cancelar</a>
            <button type="button" wire:click="guardarSolicitudTTHH" wire:loading.attr="disabled" wire:target="guardarSolicitudTTHH"
                @disabled(!$this->colaborador || $this->solicitudAbierta)
                class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg shadow-sm disabled:opacity-40 disabled:cursor-not-allowed">
                <i class="fas fa-paper-plane" wire:loading.remove wire:target="guardarSolicitudTTHH"></i>
                <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="guardarSolicitudTTHH"></i>
                Crear solicitud
            </button>
        </div>
    </div>
</div>
