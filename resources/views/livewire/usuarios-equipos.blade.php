@php
    $iniciales = fn($nombre) => collect(preg_split('/\s+/', trim((string) $nombre)))->take(2)
        ->map(fn($p) => mb_substr($p, 0, 1))->implode('');
    $tarjetas = [
        '' => ['Usuarios activos', 'fa-users', 'text-indigo-600 bg-indigo-50', $resumen['total']],
        'con_equipos' => ['Con equipos', 'fa-laptop', 'text-emerald-600 bg-emerald-50', $resumen['con_equipos']],
        'sin_equipos' => ['Sin equipos', 'fa-box-open', 'text-amber-600 bg-amber-50', $resumen['sin_equipos']],
        'sin_acta' => ['Acta pendiente', 'fa-file-signature', 'text-red-600 bg-red-50', $resumen['sin_acta']],
    ];
@endphp

<div class="space-y-5" x-data="{ firma: { id: null, nombre: '' } }">

    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-2">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Asignación de equipos a usuarios</h1>
            <p class="text-sm text-gray-500">Asigna equipos, genera actas de entrega firmadas, sube comprobantes y códigos QR.</p>
        </div>
        <span class="inline-flex items-center gap-1.5 self-start sm:self-auto text-xs font-medium text-gray-600 bg-white border border-gray-200 px-3 py-1.5 rounded-lg shadow-sm">
            <i class="fas fa-boxes-stacked text-indigo-500"></i>
            <span class="tabular-nums font-semibold text-gray-900">{{ $resumen['disponibles'] }}</span> equipos disponibles
        </span>
    </div>

    {{-- Resumen / filtros rápidos --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($tarjetas as $clave => [$label, $icono, $color, $valor])
            @php $activo = $filtro === $clave; @endphp
            <button type="button" wire:click="$set('filtro', '{{ $activo && $clave !== '' ? '' : $clave }}')"
                aria-pressed="{{ $activo ? 'true' : 'false' }}"
                @class([
                    'p-4 bg-white rounded-xl border shadow-sm flex items-center gap-3 text-left transition',
                    'border-indigo-300 ring-1 ring-indigo-300' => $activo,
                    'border-gray-100 hover:border-gray-200' => !$activo,
                ])>
                <span class="w-10 h-10 rounded-lg flex items-center justify-center shrink-0 {{ $color }}"><i class="fas {{ $icono }}"></i></span>
                <span class="min-w-0">
                    <span class="block text-xs font-medium text-gray-500 truncate">{{ $label }}</span>
                    <span class="block text-xl font-bold text-gray-900 tabular-nums">{{ $valor }}</span>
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
                placeholder="Buscar por nombre, cédula, correo, equipo o serie…">
            <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 pr-3 flex items-center text-indigo-500">
                <i class="fas fa-circle-notch fa-spin text-xs"></i>
            </span>
        </div>
        @if ($hayFiltros)
            <button type="button" wire:click="limpiarFiltros"
                class="inline-flex items-center justify-center gap-1 px-3 text-xs font-medium text-gray-500 hover:text-red-600 transition">
                <i class="fas fa-xmark"></i> Limpiar filtros
            </button>
        @endif
    </div>

    {{-- Listado --}}
    <div class="bg-white rounded-xl border border-gray-100 shadow-sm overflow-hidden">
        <div class="hidden lg:grid grid-cols-12 gap-4 px-5 py-3 bg-gray-50 border-b border-gray-100 text-[11px] font-semibold text-gray-500 uppercase tracking-wide">
            <span class="col-span-3">Usuario</span>
            <span class="col-span-4">Equipos asignados</span>
            <span class="col-span-2">Documentos</span>
            <span class="col-span-3 text-right">Acciones</span>
        </div>

        <div class="divide-y divide-gray-100 transition-opacity"
            wire:loading.class.delay="opacity-60" wire:target="search, filtro, limpiarFiltros, gotoPage, nextPage, previousPage">
            @forelse ($users as $user)
                @php
                    $nEquipos = $user->equipos->count();
                    $sinEquipos = $nEquipos === 0;
                @endphp
                <div wire:key="user-{{ $user->id }}" class="grid grid-cols-1 lg:grid-cols-12 gap-4 px-4 lg:px-5 py-4 hover:bg-gray-50/60 transition">

                    {{-- Usuario --}}
                    <div class="lg:col-span-3 flex items-start gap-3 min-w-0">
                        <span class="w-9 h-9 rounded-full bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold uppercase shrink-0">{{ $iniciales($user->name) }}</span>
                        <div class="min-w-0">
                            <p class="text-sm font-semibold text-gray-900 truncate" title="{{ $user->name }}">{{ $user->name }}</p>
                            <p class="text-xs text-gray-500 truncate" title="{{ $user->email }}">{{ $user->email }}</p>
                            <div class="mt-1 flex flex-wrap items-center gap-1">
                                @if ($user->cedula)
                                    <span class="text-[11px] font-mono text-gray-500">{{ $user->cedula }}</span>
                                @endif
                                @forelse ($user->roles as $rol)
                                    <span class="text-[11px] font-medium px-1.5 py-0.5 rounded bg-blue-50 text-blue-700">{{ $rol->name }}</span>
                                @empty
                                    <span class="text-[11px] text-gray-400 italic">Sin rol</span>
                                @endforelse
                            </div>
                        </div>
                    </div>

                    {{-- Equipos --}}
                    <div class="lg:col-span-4 min-w-0">
                        <div class="flex items-center justify-between lg:hidden mb-1">
                            <span class="text-[11px] font-semibold text-gray-500 uppercase tracking-wide">Equipos · {{ $nEquipos }}</span>
                        </div>
                        <ul class="space-y-1">
                            @foreach ($user->equipos as $equipo)
                                <li wire:key="eq-{{ $user->id }}-{{ $equipo->id }}" class="group flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center shrink-0"><i class="fas fa-laptop text-[10px]"></i></span>
                                    <span class="min-w-0 flex-1 text-xs leading-tight">
                                        <span class="block text-gray-800 truncate">{{ $equipo->nombre }} <span class="text-gray-400">{{ $equipo->marca }}</span></span>
                                        <span class="block font-mono text-[11px] text-gray-500">{{ $equipo->serie }}</span>
                                    </span>
                                    <button type="button" title="Desasignar equipo" aria-label="Desasignar {{ $equipo->serie }}"
                                        wire:click="eliminarEquipo({{ $user->id }}, {{ $equipo->id }})"
                                        wire:confirm="¿Desasignar {{ $equipo->nombre }} ({{ $equipo->serie }}) de {{ $user->name }}? El equipo quedará disponible."
                                        wire:loading.attr="disabled" wire:target="eliminarEquipo({{ $user->id }}, {{ $equipo->id }})"
                                        class="w-7 h-7 shrink-0 inline-flex items-center justify-center rounded-md text-gray-300 group-hover:text-gray-500 hover:!text-red-600 hover:bg-red-50 transition disabled:opacity-40">
                                        <i class="fas fa-link-slash text-xs"></i>
                                    </button>
                                </li>
                            @endforeach
                        </ul>
                        @if ($sinEquipos)
                            <p class="text-xs text-gray-400 italic">Sin equipos asignados</p>
                        @endif
                        <button type="button" x-on:click="$wire.open = true; $wire.agregarEquipo({{ $user->id }})"
                            class="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-indigo-600 hover:text-indigo-800 px-2 py-1 -ml-2 rounded-md hover:bg-indigo-50 transition">
                            <i class="fas fa-plus text-[10px]"></i> Agregar equipo
                        </button>
                    </div>

                    {{-- Documentos --}}
                    <div class="lg:col-span-2 flex lg:flex-col items-start gap-1.5 flex-wrap">
                        @if ($user->ruta_firma)
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700"><i class="fas fa-file-circle-check"></i> Acta firmada</span>
                        @elseif (!$sinEquipos)
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-md bg-red-50 text-red-600"><i class="fas fa-file-circle-exclamation"></i> Acta pendiente</span>
                        @endif
                        @if ($user->ruta_comprobante)
                            <span class="inline-flex items-center gap-1 text-[11px] font-medium px-2 py-0.5 rounded-md bg-sky-50 text-sky-700"><i class="fas fa-paperclip"></i> Comprobante</span>
                        @endif
                        @if ($user->qr_codigo)
                            <a href="{{ asset('storage/' . $user->qr_codigo) }}?v={{ $user->updated_at?->timestamp }}" target="_blank" rel="noopener"
                                title="Ver QR" class="block">
                                <img class="w-14 h-14 rounded-md border border-gray-200 bg-white p-0.5 hover:ring-2 hover:ring-indigo-300 transition" loading="lazy"
                                    src="{{ asset('storage/' . $user->qr_codigo) }}?v={{ $user->updated_at?->timestamp }}"
                                    alt="QR de {{ $user->name }}">
                            </a>
                        @endif
                    </div>

                    {{-- Acciones --}}
                    <div class="lg:col-span-3 flex flex-wrap items-start lg:justify-end gap-2">
                        <button type="button" @disabled($sinEquipos)
                            title="{{ $sinEquipos ? 'Asigna al menos un equipo para firmar el acta' : 'Capturar firma y generar acta' }}"
                            x-on:click="firma = { id: {{ $user->id }}, nombre: @js($user->name) }; $wire.modalFirma = true"
                            class="inline-flex items-center gap-1.5 text-xs font-medium text-white bg-indigo-600 hover:bg-indigo-700 px-3 py-2 rounded-lg shadow-sm transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fas fa-signature"></i> Firmar acta
                        </button>

                        <button type="button" @disabled($sinEquipos)
                            title="{{ $sinEquipos ? 'Sin equipos para el acta' : 'Descargar acta sin firmar (Word)' }}" aria-label="Acta sin firmar"
                            wire:click="generar({{ $user->id }})" wire:loading.attr="disabled" wire:target="generar({{ $user->id }})"
                            class="w-8 h-8 inline-flex items-center justify-center text-blue-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fas fa-file-word text-xs" wire:loading.remove wire:target="generar({{ $user->id }})"></i>
                            <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="generar({{ $user->id }})"></i>
                        </button>

                        <button type="button" title="{{ $user->ruta_comprobante ? 'Reemplazar comprobante' : 'Subir comprobante' }}" aria-label="Subir comprobante"
                            x-on:click="$wire.upload = true; $wire.uploadFile({{ $user->id }})"
                            class="w-8 h-8 inline-flex items-center justify-center text-amber-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition">
                            <i class="fas fa-upload text-xs"></i>
                        </button>

                        @php $tieneDocs = $user->ruta_firma || $user->ruta_comprobante; @endphp
                        <button type="button" @disabled(!$tieneDocs)
                            title="{{ $tieneDocs ? 'Descargar documentos' : 'Sin documentos para descargar' }}" aria-label="Descargar documentos"
                            wire:click="abrirModalDescargas({{ $user->id }})" wire:loading.attr="disabled" wire:target="abrirModalDescargas({{ $user->id }})"
                            class="w-8 h-8 inline-flex items-center justify-center text-gray-600 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition disabled:opacity-40 disabled:cursor-not-allowed">
                            <i class="fas fa-download text-xs" wire:loading.remove wire:target="abrirModalDescargas({{ $user->id }})"></i>
                            <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="abrirModalDescargas({{ $user->id }})"></i>
                        </button>

                        <button type="button" title="{{ $user->qr_codigo ? 'Regenerar QR' : 'Generar QR' }}" aria-label="Generar QR"
                            wire:click="generar_qr({{ $user->id }})" wire:loading.attr="disabled" wire:target="generar_qr({{ $user->id }})"
                            class="w-8 h-8 inline-flex items-center justify-center text-gray-700 bg-white border border-gray-200 hover:bg-gray-50 rounded-lg transition disabled:opacity-40">
                            <i class="fas {{ $user->qr_codigo ? 'fa-rotate' : 'fa-qrcode' }} text-xs"
                                wire:loading.class="fa-spin" wire:target="generar_qr({{ $user->id }})"></i>
                        </button>
                    </div>
                </div>
            @empty
                <div class="p-12 text-center">
                    <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-3"><i class="fas fa-user-slash"></i></div>
                    <p class="text-sm font-semibold text-gray-900">No se encontraron usuarios</p>
                    <p class="text-xs text-gray-500 mt-1">Prueba con otro término de búsqueda.</p>
                    @if ($hayFiltros)
                        <button type="button" wire:click="limpiarFiltros" class="mt-2 text-sm text-indigo-600 hover:underline">Limpiar filtros</button>
                    @endif
                </div>
            @endforelse
        </div>
    </div>

    @if ($users->hasPages())
        <div>{{ $users->links() }}</div>
    @endif

    {{-- ================= Modal equipos ================= --}}
    <x-dialog-modal wire:model="open">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-laptop text-indigo-500"></i> Asignar equipos</span>
            @if ($open && $this->usuarioSeleccionado)
                <span class="block text-xs font-normal text-gray-500 mt-0.5">
                    A <b class="text-gray-700">{{ $this->usuarioSeleccionado->name }}</b> ·
                    {{ $this->usuarioSeleccionado->equipos_count }} equipo(s) actualmente
                </span>
            @endif
        </x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="agregarEquipo" class="py-10 text-center text-gray-400">
                <i class="fas fa-circle-notch fa-spin"></i>
            </div>
            <div wire:loading.remove wire:target="agregarEquipo">
                @if ($open)
                    @php($libres = $this->equiposDisponibles)
                    <div class="relative mb-3">
                        <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400"><i class="fas fa-search text-xs"></i></span>
                        <input wire:model.live.debounce.400ms="searchEquipos" type="search" autofocus
                            class="w-full pl-9 text-sm bg-gray-50 border-gray-200 rounded-lg focus:bg-white focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500/20"
                            placeholder="Nombre, serie, marca o modelo…">
                    </div>
                    <p class="text-xs text-gray-400 mb-2">Activos y sin asignar · {{ $libres->total() }}</p>
                    <ul class="divide-y divide-gray-100 border border-gray-100 rounded-lg"
                        wire:loading.class="opacity-60" wire:target="searchEquipos, asignarEquipo">
                        @forelse ($libres as $equipo)
                            <li wire:key="libre-{{ $equipo->id }}" class="flex items-center gap-3 px-3 py-2.5 hover:bg-gray-50">
                                <span class="w-8 h-8 rounded-md bg-slate-100 text-slate-500 flex items-center justify-center shrink-0"><i class="fas fa-laptop text-xs"></i></span>
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm text-gray-800 truncate">{{ $equipo->nombre }}</span>
                                    <span class="block text-xs text-gray-500 truncate">
                                        {{ collect([$equipo->marca, $equipo->modelo])->filter()->join(' · ') ?: '—' }}
                                        · <span class="font-mono">{{ $equipo->serie }}</span>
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
                                {{ trim($searchEquipos) !== '' ? 'Sin resultados para la búsqueda.' : 'No hay equipos disponibles para asignar.' }}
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
            <button type="button" x-on:click="$wire.open = false"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Listo</button>
        </x-slot>
    </x-dialog-modal>

    {{-- ================= Modal comprobante ================= --}}
    <x-dialog-modal wire:model="upload" maxWidth="lg">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-upload text-amber-500"></i> Subir comprobante</span>
            @if ($upload && $this->usuarioSeleccionado)
                <span class="block text-xs font-normal text-gray-500 mt-0.5">De <b class="text-gray-700">{{ $this->usuarioSeleccionado->name }}</b></span>
            @endif
        </x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="uploadFile" class="py-10 text-center text-gray-400">
                <i class="fas fa-circle-notch fa-spin"></i>
            </div>
            <div wire:loading.remove wire:target="uploadFile">
                @if ($upload)
                    <form id="form-comprobante" wire:submit="guardarArchivo" wire:key="form-{{ $userIdSeleccionado }}"
                        x-data="{ arrastrando: false, nombre: '' }">
                        <label x-on:dragover.prevent="arrastrando = true" x-on:dragleave.prevent="arrastrando = false"
                            x-on:drop="arrastrando = false"
                            x-bind:class="arrastrando ? 'border-indigo-400 bg-indigo-50' : 'border-gray-300 bg-gray-50 hover:bg-gray-100'"
                            class="relative flex flex-col items-center justify-center gap-2 px-4 py-8 border-2 border-dashed rounded-xl cursor-pointer transition text-center">
                            <i class="fas fa-cloud-arrow-up text-2xl text-gray-400"></i>
                            <span class="text-sm text-gray-700" x-show="!nombre">Arrastra el archivo aquí o <b class="text-indigo-600">selecciónalo</b></span>
                            <span class="text-sm font-medium text-gray-800 break-all" x-show="nombre" x-text="nombre"></span>
                            <span class="text-xs text-gray-400">PDF, Word o imagen · máx. 50 MB</span>
                            <input type="file" wire:model="archivo" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                                x-on:change="nombre = $event.target.files[0]?.name ?? ''"
                                class="absolute inset-0 opacity-0 cursor-pointer">
                        </label>
                        <div wire:loading wire:target="archivo" class="mt-2 text-xs text-indigo-600">
                            <i class="fas fa-circle-notch fa-spin"></i> Cargando archivo…
                        </div>
                        @error('archivo')
                            <p class="mt-2 text-xs text-red-600"><i class="fas fa-circle-exclamation"></i> {{ $message }}</p>
                        @enderror
                    </form>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <div class="flex gap-2">
                <button type="button" x-on:click="$wire.upload = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cancelar</button>
                <button type="submit" form="form-comprobante" wire:loading.attr="disabled" wire:target="archivo, guardarArchivo"
                    class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                    <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="guardarArchivo"></i> Guardar
                </button>
            </div>
        </x-slot>
    </x-dialog-modal>

    {{-- ================= Modal descargas (solo cuando hay ambos documentos) ================= --}}
    <x-dialog-modal wire:model="descargar" maxWidth="md">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-download text-indigo-500"></i> Descargar documentos</span>
        </x-slot>

        <x-slot name="content">
            <div class="space-y-2">
                @if ($tieneFirma)
                    <button type="button" wire:click="descargarFirma" wire:loading.attr="disabled" wire:target="descargarFirma"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-lg border border-gray-200 hover:border-emerald-300 hover:bg-emerald-50/50 text-left transition disabled:opacity-50">
                        <span class="w-9 h-9 rounded-lg bg-emerald-50 text-emerald-600 flex items-center justify-center"><i class="fas fa-file-signature"></i></span>
                        <span class="flex-1">
                            <span class="block text-sm font-semibold text-gray-900">Acta firmada</span>
                            <span class="block text-xs text-gray-500">Documento Word con firma digital</span>
                        </span>
                        <i class="fas fa-arrow-down text-gray-400"></i>
                    </button>
                @endif
                @if ($tieneComprobante)
                    <button type="button" wire:click="descargarComprobante" wire:loading.attr="disabled" wire:target="descargarComprobante"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-lg border border-gray-200 hover:border-sky-300 hover:bg-sky-50/50 text-left transition disabled:opacity-50">
                        <span class="w-9 h-9 rounded-lg bg-sky-50 text-sky-600 flex items-center justify-center"><i class="fas fa-paperclip"></i></span>
                        <span class="flex-1">
                            <span class="block text-sm font-semibold text-gray-900">Comprobante</span>
                            <span class="block text-xs text-gray-500">Archivo cargado manualmente</span>
                        </span>
                        <i class="fas fa-arrow-down text-gray-400"></i>
                    </button>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" x-on:click="$wire.descargar = false"
                class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cerrar</button>
        </x-slot>
    </x-dialog-modal>

    {{-- ================= Modal firma ================= --}}
    <x-dialog-modal wire:model="modalFirma">
        <x-slot name="title">
            <span class="flex items-center gap-2"><i class="fas fa-signature text-indigo-500"></i> Firma del acta de entrega</span>
            <span class="block text-xs font-normal text-gray-500 mt-0.5">Firma de <b class="text-gray-700" x-text="firma.nombre"></b></span>
        </x-slot>

        <x-slot name="content">
            <div class="flex flex-col items-center"
                x-data="{
                    pad: null,
                    vacio: true,
                    guardando: false,
                    preparar() {
                        // Espera a que termine la animación del modal para medir el lienzo
                        setTimeout(() => {
                            const c = this.$refs.canvas;
                            const ratio = Math.max(window.devicePixelRatio || 1, 1);
                            c.width = c.offsetWidth * ratio;
                            c.height = c.offsetHeight * ratio;
                            c.getContext('2d').scale(ratio, ratio);
                            if (!this.pad) {
                                this.pad = new SignaturePad(c, { backgroundColor: 'rgb(255,255,255)' });
                                this.pad.addEventListener('endStroke', () => this.vacio = this.pad.isEmpty());
                            }
                            this.limpiar();
                        }, 350);
                    },
                    limpiar() {
                        this.pad?.clear();
                        this.vacio = true;
                    },
                    async guardar() {
                        if (this.guardando) return;
                        if (!this.pad || this.pad.isEmpty()) {
                            Swal.fire({ icon: 'warning', title: 'Firma vacía', text: 'Dibuje la firma antes de guardar.' });
                            return;
                        }
                        this.guardando = true;
                        try {
                            await this.$wire.guardarYDescargarFirmado(firma.id, this.pad.toDataURL('image/png'));
                        } finally {
                            this.guardando = false;
                        }
                    }
                }"
                x-on:firma-limpiar.window="limpiar()"
                x-on:firma-guardar.window="guardar()"
                x-init="$watch('$wire.modalFirma', abierto => abierto && preparar())">

                <div wire:ignore class="relative w-full max-w-lg border-2 border-dashed border-gray-300 rounded-xl bg-white overflow-hidden">
                    <canvas x-ref="canvas" class="w-full h-52 touch-none cursor-crosshair block"></canvas>
                    <div x-show="vacio" class="pointer-events-none absolute inset-0 flex flex-col items-center justify-end pb-6 text-gray-300">
                        <span class="w-2/3 border-b border-gray-300 mb-2"></span>
                        <span class="text-xs">Firme aquí con el mouse o el dedo</span>
                    </div>
                </div>

                <p class="mt-3 text-xs text-gray-500 text-center max-w-lg">
                    Al guardar se genera el acta con los equipos asignados actualmente y se descarga automáticamente.
                </p>
            </div>
        </x-slot>

        <x-slot name="footer">
            <div class="w-full flex items-center justify-between gap-2">
                <button type="button" x-on:click="$wire.modalFirma = false"
                    class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg">Cancelar</button>
                <div class="flex gap-2">
                    <button type="button" x-on:click="$dispatch('firma-limpiar')"
                        class="inline-flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-gray-600 hover:text-gray-900 rounded-lg hover:bg-gray-200/60">
                        <i class="fas fa-eraser text-xs"></i> Limpiar
                    </button>
                    <button type="button" x-on:click="$dispatch('firma-guardar')"
                        wire:loading.attr="disabled" wire:target="guardarYDescargarFirmado"
                        class="inline-flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-white bg-indigo-600 hover:bg-indigo-700 rounded-lg disabled:opacity-50">
                        <i class="fas fa-circle-notch fa-spin" wire:loading wire:target="guardarYDescargarFirmado"></i>
                        <i class="fas fa-file-signature" wire:loading.remove wire:target="guardarYDescargarFirmado"></i>
                        Guardar y descargar
                    </button>
                </div>
            </div>
        </x-slot>
    </x-dialog-modal>

    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    @endpush
</div>
