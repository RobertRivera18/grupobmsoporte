@php
    $iniciales = fn($nombre) => collect(preg_split('/\s+/', trim((string) $nombre)))->take(2)
        ->map(fn($p) => mb_substr($p, 0, 1))->implode('');
    $iconoTipo = fn($tipo) => match ((int) $tipo) {
        4 => 'fa-sim-card',
        10, 19 => 'fa-gauge-high',
        3, 20 => 'fa-tablet-screen-button',
        5 => 'fa-laptop',
        16 => 'fa-mobile-screen',
        default => 'fa-box',
    };
    $filtros = [
        'sin_integrantes' => ['Sin integrantes', 'fa-user-slash', 'text-red-600 bg-red-50'],
        'sin_equipos' => ['Sin equipos', 'fa-box-open', 'text-amber-600 bg-amber-50'],
        'sin_comprobante' => ['Sin comprobante', 'fa-file-circle-xmark', 'text-slate-600 bg-slate-100'],
    ];
@endphp

<div class="space-y-5">

    {{-- Encabezado --}}
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Equipos y cuadrillas</h1>
        <p class="text-sm text-gray-500">Asigna integrantes y equipos, sube comprobantes y genera actas firmadas.</p>
    </div>

    {{-- Resumen / filtros rápidos --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <button type="button" wire:click="$set('filtro', '')"
            @class([
                'p-4 bg-white rounded-xl border shadow-sm flex items-center gap-3 text-left transition',
                'border-indigo-300 ring-1 ring-indigo-300' => $filtro === '',
                'border-gray-100 hover:border-gray-200' => $filtro !== '',
            ])>
            <span class="w-10 h-10 rounded-lg flex items-center justify-center text-indigo-600 bg-indigo-50"><i class="fas fa-people-group"></i></span>
            <span>
                <span class="block text-xs font-medium text-gray-500">Cuadrillas</span>
                <span class="block text-xl font-bold text-gray-900 tabular-nums">{{ $resumen['total'] }}</span>
            </span>
        </button>
        @foreach ($filtros as $clave => [$label, $icono, $color])
            @php $activo = $filtro === $clave; @endphp
            <button type="button" wire:click="$set('filtro', '{{ $activo ? '' : $clave }}')"
                @class([
                    'p-4 bg-white rounded-xl border shadow-sm flex items-center gap-3 text-left transition',
                    'border-indigo-300 ring-1 ring-indigo-300' => $activo,
                    'border-gray-100 hover:border-gray-200' => !$activo,
                ])>
                <span class="w-10 h-10 rounded-lg flex items-center justify-center {{ $color }}"><i class="fas {{ $icono }}"></i></span>
                <span>
                    <span class="block text-xs font-medium text-gray-500">{{ $label }}</span>
                    <span class="block text-xl font-bold text-gray-900 tabular-nums">{{ $resumen[$clave] }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Búsqueda --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm p-4 flex flex-col sm:flex-row gap-3">
        <div class="relative flex-1">
            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
            <input wire:model.live.debounce.400ms="search" type="search" aria-label="Buscar"
                class="w-full pl-9 pr-8 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20 transition"
                placeholder="Buscar cuadrilla, integrante o serie…">
            <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 pr-3 flex items-center text-indigo-500">
                <i class="fas fa-circle-notch fa-spin text-xs"></i>
            </span>
        </div>
        @unless ($ciudadFija)
            <select wire:model.live="ciudad" aria-label="Ciudad"
                class="sm:w-48 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20">
                <option value="">Todas las ciudades</option>
                @foreach (\App\Models\Cuadrilla::CIUDADES as $id => $nombre)
                    <option value="{{ $id }}">{{ $nombre }}</option>
                @endforeach
            </select>
        @endunless
        @if ($hayFiltros)
            <button type="button" wire:click="limpiarFiltros"
                class="inline-flex items-center justify-center gap-1 px-3 text-xs font-medium text-gray-500 hover:text-red-600 transition">
                <i class="fas fa-xmark"></i> Limpiar
            </button>
        @endif
    </div>

    {{-- Tarjetas --}}
    <div class="grid grid-cols-1 lg:grid-cols-2 2xl:grid-cols-3 gap-4 transition-opacity"
        wire:loading.class.delay="opacity-60" wire:target="search, ciudad, filtro, limpiarFiltros, gotoPage, nextPage, previousPage">
        @forelse ($cuadrillas as $cuadrilla)
            @php
                $nUsers = $cuadrilla->usersActivos->count();
                $nEquipos = $cuadrilla->equiposActivos->count();
            @endphp
            <article wire:key="cuadrilla-{{ $cuadrilla->id }}" class="bg-white rounded-xl border border-gray-100 shadow-sm flex flex-col">

                {{-- Cabecera --}}
                <header class="px-4 pt-4 pb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h3 class="font-semibold text-gray-900 truncate" title="{{ $cuadrilla->cua_nombre }}">{{ $cuadrilla->cua_nombre }}</h3>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            @include('livewire.recargas.partials.ciudad-badge')
                            <span @class([
                                'inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-md',
                                'bg-emerald-50 text-emerald-700' => $cuadrilla->estado == 1,
                                'bg-amber-50 text-amber-700' => $cuadrilla->estado != 1,
                            ])>{{ \App\Models\Cuadrilla::ESTADOS[(int) $cuadrilla->estado] ?? '—' }}</span>
                        </div>
                    </div>
                    @if ($cuadrilla->ruta_comprobante)
                        <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-md bg-emerald-50 text-emerald-700" title="Tiene comprobante">
                            <i class="fas fa-file-circle-check"></i> Comprobante
                        </span>
                    @else
                        <span class="shrink-0 inline-flex items-center gap-1 text-[11px] font-medium px-2 py-1 rounded-md bg-gray-100 text-gray-500">
                            <i class="fas fa-file-circle-xmark"></i> Sin comprobante
                        </span>
                    @endif
                </header>

                {{-- Integrantes --}}
                <section class="px-4 py-3 border-t border-gray-50">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                            Integrantes <span class="ml-1 text-gray-400 font-medium">{{ $nUsers }}</span>
                        </h4>
                        @if ($esAdmin)
                            <button type="button" x-on:click="$wire.open = true; $wire.agregarColaborador({{ $cuadrilla->id }})"
                                class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-800 px-2 py-1 rounded-md hover:bg-indigo-50 transition">
                                <i class="fas fa-user-plus text-[10px]"></i> Agregar
                            </button>
                        @endif
                    </div>
                    <ul class="space-y-1">
                        @forelse ($cuadrilla->usersActivos as $user)
                            <li wire:key="col-{{ $cuadrilla->id }}-{{ $user->id }}" class="group flex items-center gap-2 py-1">
                                <span class="w-7 h-7 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-[10px] font-bold uppercase shrink-0">{{ $iniciales($user->name) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm text-gray-800 truncate">{{ $user->name }}</span>
                                    @if ($user->cedula)<span class="block text-[11px] text-gray-400">{{ $user->cedula }}</span>@endif
                                </span>
                                @if ($loop->index < 2)
                                    <span class="text-[10px] text-gray-400 shrink-0" title="Firma en las actas">{{ $loop->first ? 'Responsable' : 'Receptor' }}</span>
                                @endif
                                @if ($esAdmin)
                                    <button type="button" title="Retirar de la cuadrilla" aria-label="Retirar a {{ $user->name }}"
                                        x-on:click="const m = await window.pedirMotivo('¿Retirar a ' + @js($user->name) + '?', 'Se cerrará su asignación en ' + @js($cuadrilla->cua_nombre) + ' conservando el historial.');
                                                    if (m !== null) $wire.eliminarColaborador({{ $user->id }}, {{ $cuadrilla->id }}, m)"
                                        class="w-7 h-7 shrink-0 inline-flex items-center justify-center rounded-md text-gray-300 group-hover:text-gray-500 hover:!text-red-600 hover:bg-red-50 transition">
                                        <i class="fas fa-user-minus text-xs"></i>
                                    </button>
                                @endif
                            </li>
                        @empty
                            <li class="text-xs text-gray-400 italic py-1">Sin integrantes</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Equipos --}}
                <section class="px-4 py-3 border-t border-gray-50 flex-1">
                    <div class="flex items-center justify-between mb-2">
                        <h4 class="text-xs font-semibold text-gray-500 uppercase tracking-wide">
                            Equipos <span class="ml-1 text-gray-400 font-medium">{{ $nEquipos }}</span>
                        </h4>
                        @if ($esAdmin)
                            <button type="button" x-on:click="$wire.modalEquipos = true; $wire.agregarEquipo({{ $cuadrilla->id }})"
                                class="inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-800 px-2 py-1 rounded-md hover:bg-indigo-50 transition">
                                <i class="fas fa-plus text-[10px]"></i> Agregar
                            </button>
                        @endif
                    </div>
                    <ul class="space-y-1">
                        @forelse ($cuadrilla->equiposActivos as $equipo)
                            <li wire:key="eq-{{ $cuadrilla->id }}-{{ $equipo->id }}" class="group flex items-center gap-2 py-1">
                                <span class="w-7 h-7 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                                    <i class="fas {{ $iconoTipo($equipo->tipo_equipo_id) }} text-xs"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm text-gray-800 truncate">{{ $equipo->nombre }} <span class="text-gray-400">{{ $equipo->marca }}</span></span>
                                    <span class="block text-[11px] font-mono text-gray-500">{{ $equipo->serie }}</span>
                                </span>
                                @if ($esAdmin)
                                    <button type="button" title="Desasignar equipo" aria-label="Desasignar {{ $equipo->serie }}"
                                        x-on:click="const m = await window.pedirMotivo('¿Desasignar ' + @js($equipo->nombre . ' ' . $equipo->serie) + '?', 'El equipo quedará disponible y se conservará el historial.');
                                                    if (m !== null) $wire.eliminarEquipo({{ $cuadrilla->id }}, {{ $equipo->id }}, m)"
                                        class="w-7 h-7 shrink-0 inline-flex items-center justify-center rounded-md text-gray-300 group-hover:text-gray-500 hover:!text-red-600 hover:bg-red-50 transition">
                                        <i class="fas fa-link-slash text-xs"></i>
                                    </button>
                                @endif
                            </li>
                        @empty
                            <li class="text-xs text-gray-400 italic py-1">Sin equipos asignados</li>
                        @endforelse
                    </ul>
                </section>

                {{-- Acciones --}}
                @if ($esAdmin)
                    <footer class="px-4 py-3 border-t border-gray-100 bg-gray-50/60 rounded-b-xl flex flex-wrap items-center gap-2">
                        <button type="button" x-on:click="$wire.opciones = true; $wire.abrirModalOpciones({{ $cuadrilla->id }})"
                            @disabled($nUsers === 0)
                            title="{{ $nUsers === 0 ? 'Asigna al menos un integrante para generar actas' : 'Firmar y generar actas' }}"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-2 rounded-lg shadow-sm transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fas fa-signature"></i> Actas
                        </button>

                        <button type="button" x-on:click="$wire.upload = true; $wire.uploadFile({{ $cuadrilla->id }})"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 px-3 py-2 rounded-lg transition">
                            <i class="fas fa-upload text-[11px]"></i> {{ $cuadrilla->ruta_comprobante ? 'Reemplazar' : 'Subir' }} comprobante
                        </button>

                        @if ($cuadrilla->ruta_comprobante)
                            <button type="button" wire:click="descargarArchivo({{ $cuadrilla->id }})" wire:loading.attr="disabled"
                                wire:target="descargarArchivo({{ $cuadrilla->id }})" title="Descargar comprobante"
                                class="w-8 h-8 inline-flex items-center justify-center text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition disabled:opacity-40">
                                <i class="fas fa-download text-xs"></i>
                            </button>
                        @endif

                        @if ($nEquipos)
                            <button type="button" wire:click="actaDescargo({{ $cuadrilla->id }})" wire:loading.attr="disabled"
                                wire:target="actaDescargo({{ $cuadrilla->id }})" title="Generar acta de descargo"
                                class="ml-auto inline-flex items-center gap-1.5 text-xs font-medium text-amber-700 bg-amber-50 hover:bg-amber-100 px-3 py-2 rounded-lg transition disabled:opacity-40">
                                <i class="fas fa-file-export text-[11px]" wire:loading.remove wire:target="actaDescargo({{ $cuadrilla->id }})"></i>
                                <i class="fas fa-circle-notch fa-spin text-[11px]" wire:loading wire:target="actaDescargo({{ $cuadrilla->id }})"></i>
                                Descargo
                            </button>
                        @endif
                    </footer>
                @endif
            </article>
        @empty
            <div class="lg:col-span-2 2xl:col-span-3 bg-white rounded-xl border border-gray-100 p-12 text-center shadow-sm">
                <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3"><i class="fas fa-people-group"></i></div>
                <p class="text-sm font-semibold text-gray-900">No se encontraron cuadrillas</p>
                @if ($hayFiltros)
                    <button type="button" wire:click="limpiarFiltros" class="mt-2 text-sm text-indigo-600 hover:underline">Limpiar filtros</button>
                @endif
            </div>
        @endforelse
    </div>

    @if ($cuadrillas->hasPages())
        <div>{{ $cuadrillas->links() }}</div>
    @endif

    {{-- ================= Modal colaboradores ================= --}}
    <x-dialog-modal wire:model="open">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-user-plus text-indigo-500"></i> Agregar colaboradores</span>
            @if ($open && $this->cuadrillaSeleccionada)
                <span class="block text-xs font-normal text-gray-500 mt-0.5">
                    A <b class="text-gray-700">{{ $this->cuadrillaSeleccionada->cua_nombre }}</b> ·
                    {{ $this->cuadrillaSeleccionada->users_activos_count }} integrante(s) actualmente
                </span>
            @endif
        </x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="agregarColaborador" class="py-10 text-center text-gray-400">
                <i class="fas fa-circle-notch fa-spin"></i>
            </div>
            <div wire:loading.remove wire:target="agregarColaborador">
                @if ($open)
                    @php($disponibles = $this->colaboradoresDisponibles)
                    <div class="relative mb-3">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
                        <input wire:model.live.debounce.400ms="searchColaboradores" type="search" autofocus
                            class="w-full pl-9 text-sm bg-gray-50 border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            placeholder="Nombre o cédula…">
                    </div>
                    <p class="text-xs text-gray-400 mb-2">Activos y sin cuadrilla · {{ $disponibles->total() }}</p>
                    <ul class="divide-y divide-gray-100 border border-gray-100 rounded-lg"
                        wire:loading.class="opacity-60" wire:target="searchColaboradores, asignarColaborador">
                        @forelse ($disponibles as $colaborador)
                            <li wire:key="disp-col-{{ $colaborador->id }}" class="flex items-center gap-3 px-3 py-2.5 hover:bg-gray-50">
                                <span class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center text-[11px] font-bold uppercase shrink-0">{{ $iniciales($colaborador->name) }}</span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm text-gray-800 truncate">{{ $colaborador->name }}</span>
                                    <span class="block text-xs text-gray-500">{{ $colaborador->cedula ?: '—' }}</span>
                                </span>
                                <button type="button" wire:click="asignarColaborador({{ $colaborador->id }})"
                                    wire:loading.attr="disabled" wire:target="asignarColaborador"
                                    class="shrink-0 inline-flex items-center gap-1 text-xs font-medium px-3 py-1.5 text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg disabled:opacity-50">
                                    <i class="fas fa-plus text-[10px]"></i> Asignar
                                </button>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-gray-500">
                                {{ trim($searchColaboradores) !== '' ? 'Sin resultados para la búsqueda.' : 'No hay colaboradores disponibles.' }}
                            </li>
                        @endforelse
                    </ul>
                    @if ($disponibles->hasPages())
                        <div class="mt-3">{{ $disponibles->onEachSide(1)->links(data: ['scrollTo' => false]) }}</div>
                    @endif
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" x-on:click="$wire.open = false"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Listo</button>
        </x-slot>
    </x-dialog-modal>

    {{-- ================= Modal equipos ================= --}}
    <x-dialog-modal wire:model="modalEquipos">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-box text-indigo-500"></i> Agregar equipos</span>
            @if ($modalEquipos && $this->cuadrillaSeleccionada)
                <span class="block text-xs font-normal text-gray-500 mt-0.5">
                    A <b class="text-gray-700">{{ $this->cuadrillaSeleccionada->cua_nombre }}</b> ·
                    {{ $this->cuadrillaSeleccionada->equipos_activos_count }} equipo(s) actualmente
                </span>
            @endif
        </x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="agregarEquipo" class="py-10 text-center text-gray-400">
                <i class="fas fa-circle-notch fa-spin"></i>
            </div>
            <div wire:loading.remove wire:target="agregarEquipo">
                @if ($modalEquipos)
                    @php($libres = $this->equiposDisponibles)
                    <div class="relative mb-3">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
                        <input wire:model.live.debounce.400ms="searchEquipos" type="search" autofocus
                            class="w-full pl-9 text-sm bg-gray-50 border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            placeholder="Nombre, serie, marca o modelo…">
                    </div>
                    <p class="text-xs text-gray-400 mb-2">Habilitados y sin asignar · {{ $libres->total() }}</p>
                    <ul class="divide-y divide-gray-100 border border-gray-100 rounded-lg"
                        wire:loading.class="opacity-60" wire:target="searchEquipos, asignarEquipo">
                        @forelse ($libres as $equipo)
                            <li wire:key="disp-eq-{{ $equipo->id }}" class="flex items-center gap-3 px-3 py-2.5 hover:bg-gray-50">
                                <span class="w-8 h-8 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center shrink-0">
                                    <i class="fas {{ $iconoTipo($equipo->tipo_equipo_id) }} text-xs"></i>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm text-gray-800 truncate">{{ $equipo->nombre }}</span>
                                    <span class="block text-xs text-gray-500 truncate">
                                        {{ collect([$equipo->marca, $equipo->modelo])->filter()->implode(' · ') }}
                                        <span class="font-mono">{{ $equipo->serie }}</span>
                                    </span>
                                </span>
                                <button type="button" wire:click="asignarEquipo({{ $equipo->id }})"
                                    wire:loading.attr="disabled" wire:target="asignarEquipo"
                                    class="shrink-0 inline-flex items-center gap-1 text-xs font-medium px-3 py-1.5 text-indigo-700 bg-indigo-50 hover:bg-indigo-100 rounded-lg disabled:opacity-50">
                                    <i class="fas fa-plus text-[10px]"></i> Asignar
                                </button>
                            </li>
                        @empty
                            <li class="py-8 text-center text-sm text-gray-500">
                                {{ trim($searchEquipos) !== '' ? 'Sin resultados para la búsqueda.' : 'No hay equipos disponibles.' }}
                            </li>
                        @endforelse
                    </ul>
                    @if ($libres->hasPages())
                        <div class="mt-3">{{ $libres->onEachSide(1)->links(data: ['scrollTo' => false]) }}</div>
                    @endif
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" x-on:click="$wire.modalEquipos = false"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Listo</button>
        </x-slot>
    </x-dialog-modal>

    {{-- ================= Modal comprobante ================= --}}
    <x-dialog-modal wire:model="upload" maxWidth="lg">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-file-arrow-up text-indigo-500"></i> Comprobante de entrega</span>
            @if ($upload && $this->cuadrillaSeleccionada)
                <span class="block text-xs font-normal text-gray-500 mt-0.5">{{ $this->cuadrillaSeleccionada->cua_nombre }}</span>
            @endif
        </x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="uploadFile" class="py-8 text-center text-gray-400">
                <i class="fas fa-circle-notch fa-spin"></i>
            </div>
            <div wire:loading.remove wire:target="uploadFile">
                @if ($upload)
                    <form wire:submit="guardarArchivo" class="space-y-4" wire:key="form-{{ $cuaIdSeleccionado }}"
                        x-data="{ progreso: 0, subiendo: false }"
                        x-on:livewire-upload-start="subiendo = true; progreso = 0"
                        x-on:livewire-upload-finish="subiendo = false"
                        x-on:livewire-upload-error="subiendo = false"
                        x-on:livewire-upload-progress="progreso = $event.detail.progress">

                        @if ($this->cuadrillaSeleccionada?->ruta_comprobante)
                            <p class="text-xs text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">
                                <i class="fas fa-triangle-exclamation mr-1"></i>
                                Esta cuadrilla ya tiene un comprobante; el nuevo lo reemplazará.
                            </p>
                        @endif

                        <label for="archivo-comprobante"
                            class="flex flex-col items-center justify-center gap-2 px-4 py-8 border-2 border-dashed rounded-xl cursor-pointer transition
                                   {{ $errors->has('archivo') ? 'border-red-300 bg-red-50/40' : 'border-gray-300 hover:border-indigo-400 hover:bg-indigo-50/30' }}">
                            @if ($archivo && !$errors->has('archivo'))
                                <i class="fas fa-file-circle-check text-2xl text-emerald-500"></i>
                                <span class="text-sm font-medium text-gray-800 text-center break-all">{{ $archivo->getClientOriginalName() }}</span>
                                <span class="text-xs text-gray-500">{{ number_format($archivo->getSize() / 1048576, 2) }} MB · clic para cambiar</span>
                            @else
                                <i class="fas fa-cloud-arrow-up text-2xl text-gray-400"></i>
                                <span class="text-sm font-medium text-gray-700">Haz clic para seleccionar un archivo</span>
                                <span class="text-xs text-gray-500">PDF, JPG, PNG o Word · máx. 50 MB</span>
                            @endif
                            <input id="archivo-comprobante" type="file" wire:model="archivo" class="sr-only"
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                        </label>

                        <div x-show="subiendo" x-cloak class="w-full h-1.5 bg-gray-100 rounded-full overflow-hidden">
                            <div class="h-full bg-indigo-500 transition-all" x-bind:style="`width: ${progreso}%`"></div>
                        </div>

                        @error('archivo')
                            <p class="text-xs text-red-600"><i class="fas fa-circle-exclamation mr-1"></i>{{ $message }}</p>
                        @enderror

                        <div class="flex justify-end gap-2">
                            <button type="button" x-on:click="$wire.upload = false"
                                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cancelar</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="archivo, guardarArchivo"
                                @disabled(!$archivo)
                                class="inline-flex items-center gap-2 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed">
                                <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="guardarArchivo"></i>
                                Guardar comprobante
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer"></x-slot>
    </x-dialog-modal>

    {{-- ================= Modal actas (firma en el navegador) ================= --}}
    <x-dialog-modal wire:model="opciones">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-signature text-indigo-500"></i> Firmar y generar actas</span>
            @if ($opciones && $this->cuadrillaSeleccionada)
                <span class="block text-xs font-normal text-gray-500 mt-0.5">{{ $this->cuadrillaSeleccionada->cua_nombre }}</span>
            @endif
        </x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="abrirModalOpciones" class="py-10 text-center text-gray-400">
                <i class="fas fa-circle-notch fa-spin"></i>
            </div>
            <div wire:loading.remove wire:target="abrirModalOpciones">
                @if ($opciones && $cuaIdSeleccionado)
                    @php($dos = count($firmantes) > 1)
                    <div wire:key="firma-{{ $cuaIdSeleccionado }}-{{ $sesionFirma }}"
                        x-data="{
                            paso: 'responsable',
                            dibujando: false,
                            hayTrazo: false,
                            img: { responsable: null, receptor: null },
                            dos: {{ $dos ? 'true' : 'false' }},
                            preparar() {
                                const c = this.$refs.lienzo, dpr = window.devicePixelRatio || 1;
                                if (c.width === Math.round(c.offsetWidth * dpr)) return;
                                c.width = Math.round(c.offsetWidth * dpr);
                                c.height = Math.round(c.offsetHeight * dpr);
                                const ctx = c.getContext('2d');
                                ctx.scale(dpr, dpr);
                                ctx.lineWidth = 2.2; ctx.lineCap = 'round'; ctx.lineJoin = 'round'; ctx.strokeStyle = '#111827';
                                this.hayTrazo = false;
                            },
                            punto(e) {
                                const r = this.$refs.lienzo.getBoundingClientRect();
                                return [e.clientX - r.left, e.clientY - r.top];
                            },
                            iniciar(e) {
                                this.preparar();
                                const c = this.$refs.lienzo, ctx = c.getContext('2d');
                                c.setPointerCapture(e.pointerId);
                                ctx.beginPath();
                                ctx.moveTo(...this.punto(e));
                                this.dibujando = true;
                            },
                            mover(e) {
                                if (!this.dibujando) return;
                                const ctx = this.$refs.lienzo.getContext('2d');
                                ctx.lineTo(...this.punto(e));
                                ctx.stroke();
                                this.hayTrazo = true;
                            },
                            limpiar() {
                                const c = this.$refs.lienzo;
                                c.getContext('2d').clearRect(0, 0, c.width, c.height);
                                this.hayTrazo = false;
                            },
                            guardar() {
                                if (!this.hayTrazo) return;
                                const data = this.$refs.lienzo.toDataURL('image/png');
                                this.$wire.$set(this.paso === 'responsable' ? 'firmaResponsable' : 'firmaReceptor', data, false);
                                this.img[this.paso] = data;
                                this.limpiar();
                                if (this.paso === 'responsable' && !this.img.receptor) this.paso = 'receptor';
                            },
                            rehacer(tipo) {
                                this.img[tipo] = null;
                                this.$wire.$set(tipo === 'responsable' ? 'firmaResponsable' : 'firmaReceptor', null, false);
                                this.paso = tipo;
                                this.limpiar();
                            }
                        }">

                        {{-- Firmantes --}}
                        <div class="grid grid-cols-2 gap-3 mb-4">
                            @foreach (['responsable' => 0, 'receptor' => 1] as $tipo => $i)
                                <button type="button" x-on:click="paso = '{{ $tipo }}'"
                                    class="text-left p-3 rounded-xl border transition"
                                    x-bind:class="paso === '{{ $tipo }}' ? 'border-indigo-500 ring-1 ring-indigo-500 bg-indigo-50/40' : 'border-gray-200 hover:border-gray-300'">
                                    <span class="flex items-center justify-between">
                                        <span class="text-[11px] font-semibold uppercase tracking-wide text-gray-500">{{ ucfirst($tipo) }}</span>
                                        <i class="fas text-xs" x-bind:class="img.{{ $tipo }} ? 'fa-circle-check text-emerald-500' : 'fa-pen-nib text-gray-300'"></i>
                                    </span>
                                    <span class="block text-sm font-medium text-gray-800 truncate mt-0.5">{{ $firmantes[$i] ?? 'Sin colaborador' }}</span>
                                    <template x-if="img.{{ $tipo }}">
                                        <span class="mt-2 flex items-center justify-between gap-2">
                                            <img x-bind:src="img.{{ $tipo }}" alt="Firma {{ $tipo }}" class="h-10 max-w-[70%] object-contain bg-white rounded border border-gray-100">
                                            <span x-on:click.stop="rehacer('{{ $tipo }}')" class="text-[11px] text-indigo-600 hover:underline cursor-pointer">Rehacer</span>
                                        </span>
                                    </template>
                                </button>
                            @endforeach
                        </div>

                        {{-- Lienzo --}}
                        <div class="relative bg-white rounded-xl border-2 border-dashed border-gray-300" wire:ignore>
                            <canvas x-ref="lienzo" class="w-full cursor-crosshair rounded-xl"
                                style="height: 220px; touch-action: none;"
                                x-on:pointerdown.prevent="iniciar($event)"
                                x-on:pointermove.prevent="mover($event)"
                                x-on:pointerup="dibujando = false"
                                x-on:pointercancel="dibujando = false"></canvas>
                            <span x-show="!hayTrazo" class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-gray-300">
                                Firme aquí — <span class="ml-1" x-text="paso === 'responsable' ? 'responsable' : 'receptor'"></span>
                            </span>
                            <span class="pointer-events-none absolute left-6 right-6 bottom-10 border-b border-gray-200"></span>
                        </div>

                        <div class="flex flex-wrap gap-2 justify-end mt-3">
                            <button type="button" x-on:click="limpiar()" x-bind:disabled="!hayTrazo"
                                class="px-3 py-2 text-xs font-medium text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg disabled:opacity-40">
                                <i class="fas fa-eraser mr-1"></i>Limpiar
                            </button>
                            <button type="button" x-on:click="guardar()" x-bind:disabled="!hayTrazo"
                                class="px-3 py-2 text-xs font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-40">
                                <i class="fas fa-check mr-1"></i>
                                <span x-text="paso === 'responsable' ? 'Guardar firma del responsable' : 'Guardar firma del receptor'"></span>
                            </button>
                        </div>

                        {{-- Generar --}}
                        <div class="mt-5 pt-4 border-t border-gray-100 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button type="button" wire:click="generar({{ $cuaIdSeleccionado }})"
                                wire:loading.attr="disabled" wire:target="generar, generarActaEquipo"
                                x-bind:disabled="!(img.responsable && img.receptor)"
                                class="flex items-center gap-3 px-4 py-3 text-left rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100 text-emerald-800 transition disabled:opacity-40 disabled:cursor-not-allowed">
                                <i class="fas fa-sim-card text-lg"></i>
                                <span>
                                    <span class="block text-sm font-semibold">Acta de chip</span>
                                    <span class="block text-[11px] opacity-80">Requiere ambas firmas</span>
                                </span>
                            </button>
                            <button type="button" wire:click="generarActaEquipo({{ $cuaIdSeleccionado }})"
                                wire:loading.attr="disabled" wire:target="generar, generarActaEquipo"
                                x-bind:disabled="!(img.responsable && (img.receptor || !dos))"
                                class="flex items-center gap-3 px-4 py-3 text-left rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100 text-blue-800 transition disabled:opacity-40 disabled:cursor-not-allowed">
                                <i class="fas fa-tablet-screen-button text-lg"></i>
                                <span>
                                    <span class="block text-sm font-semibold">Acta de equipos / medidor</span>
                                    <span class="block text-[11px] opacity-80">{{ $dos ? 'Requiere ambas firmas' : 'Requiere la firma del responsable' }}</span>
                                </span>
                            </button>
                        </div>
                        <p wire:loading wire:target="generar, generarActaEquipo" class="mt-3 text-sm text-indigo-600">
                            <i class="fas fa-circle-notch fa-spin mr-1"></i> Generando acta…
                        </p>
                    </div>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" x-on:click="$wire.opciones = false; $wire.cerrarModal()"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cerrar</button>
        </x-slot>
    </x-dialog-modal>
</div>

@script
<script>
    // Confirmación con motivo de salida/desasignación (se guarda en el historial).
    // Devuelve el motivo (puede ser '') o null si se cancela.
    window.pedirMotivo = async (titulo, texto) => {
        const r = await Swal.fire({
            icon: 'warning',
            title: titulo,
            text: texto,
            input: 'text',
            inputLabel: 'Motivo (opcional)',
            inputPlaceholder: 'Desasignación manual',
            inputAttributes: { maxlength: 255 },
            showCancelButton: true,
            confirmButtonText: 'Confirmar',
            cancelButtonText: 'Cancelar',
            confirmButtonColor: '#dc2626',
            reverseButtons: true,
        });
        return r.isConfirmed ? (r.value || '') : null;
    };
</script>
@endscript
