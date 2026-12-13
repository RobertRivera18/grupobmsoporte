@php
    $editando = (bool) $cuadrillaId;
    $iniciales = fn($nombre) => collect(preg_split('/\s+/', trim($nombre)))->take(2)
        ->map(fn($p) => mb_substr($p, 0, 1))->implode('');
@endphp

<div x-data="{ guardando: false }"
    x-on:beforeunload.window="if ($refs.estado.dataset.dirty === '1' && !guardando) { $event.preventDefault(); $event.returnValue = ''; }">

    <span x-ref="estado" class="hidden" data-dirty="{{ $hayCambios ? '1' : '0' }}"></span>

    <form wire:submit="guardar" x-on:submit="guardando = true">

        {{-- Encabezado --}}
        <div class="mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-lg">
                    <i class="fas fa-people-group"></i>
                </div>
                <div>
                    <p class="text-xs font-semibold text-red-600 uppercase tracking-wider">
                        {{ $editando ? 'Editar cuadrilla' : 'Nueva cuadrilla' }}
                    </p>
                    <h1 class="text-xl font-bold text-gray-900">
                        {{ $cua_nombre !== '' ? $cua_nombre : 'Sin nombre' }}
                    </h1>
                </div>
            </div>

            @if ($cuadrilla)
                <div class="flex items-center gap-2">
                    <span @class([
                        'inline-flex items-center gap-1.5 text-xs font-semibold px-2.5 py-1 rounded-full border',
                        'bg-emerald-50 text-emerald-700 border-emerald-200' => $cuadrilla->estado == 1,
                        'bg-amber-50 text-amber-700 border-amber-200' => $cuadrilla->estado != 1,
                    ])>
                        <span @class(['w-1.5 h-1.5 rounded-full', 'bg-emerald-500' => $cuadrilla->estado == 1, 'bg-amber-500' => $cuadrilla->estado != 1])></span>
                        {{ \App\Models\Cuadrilla::ESTADOS[(int) $cuadrilla->estado] ?? '—' }}
                    </span>
                    <span class="text-xs text-gray-400">Creada {{ $cuadrilla->created_at?->translatedFormat('d M Y') }}</span>
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-start">

            {{-- ============ Columna izquierda: datos ============ --}}
            <div class="space-y-5 lg:sticky lg:top-20">
                <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5 space-y-5">
                    <h2 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                        <i class="fas fa-id-card text-gray-400"></i> Datos generales
                    </h2>

                    {{-- Nombre --}}
                    <div>
                        <label for="cua_nombre" class="block text-xs font-medium text-gray-700 mb-1.5">
                            Nombre de la cuadrilla <span class="text-red-500">*</span>
                        </label>
                        <input id="cua_nombre" type="text" wire:model.blur="cua_nombre" maxlength="255" autocomplete="off"
                            placeholder="Ej. Cuadrilla Norte 01"
                            @class([
                                'w-full text-sm rounded-lg transition',
                                'border-red-400 focus:border-red-500 focus:ring-red-500/20 bg-red-50/40' => $errors->has('cua_nombre'),
                                'border-gray-300 focus:border-red-500 focus:ring-red-500/20' => !$errors->has('cua_nombre'),
                            ])>
                        @error('cua_nombre')
                            <p class="mt-1 text-xs text-red-600 flex items-center gap-1">
                                <i class="fas fa-circle-exclamation"></i> {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Empresa --}}
                    <fieldset>
                        <legend class="block text-xs font-medium text-gray-700 mb-1.5">Empresa</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Models\Cuadrilla::EMPRESAS as $id => $nombre)
                                <label @class([
                                    'flex items-center gap-2 px-3 py-2.5 rounded-lg border cursor-pointer transition text-sm',
                                    'border-red-500 bg-red-50 text-red-700 ring-1 ring-red-500' => $cua_empresa === $id,
                                    'border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50' => $cua_empresa !== $id,
                                ])>
                                    <input type="radio" wire:model.live="cua_empresa" value="{{ $id }}" class="sr-only">
                                    <i class="fas {{ $id === 1 ? 'fa-tower-cell' : 'fa-bolt' }} text-xs"></i>
                                    <span class="font-medium">{{ $nombre }}</span>
                                    @if ($cua_empresa === $id)
                                        <i class="fas fa-check ml-auto text-xs"></i>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Ciudad --}}
                    <fieldset @disabled($ciudadFija)>
                        <legend class="block text-xs font-medium text-gray-700 mb-1.5">Ciudad</legend>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Models\Cuadrilla::CIUDADES as $id => $nombre)
                                <label @class([
                                    'flex items-center gap-2 px-3 py-2.5 rounded-lg border transition text-sm',
                                    'cursor-pointer' => !$ciudadFija,
                                    'cursor-not-allowed opacity-60' => $ciudadFija && $cua_ciudad !== $id,
                                    'border-red-500 bg-red-50 text-red-700 ring-1 ring-red-500' => $cua_ciudad === $id,
                                    'border-gray-200 text-gray-600 hover:border-gray-300 hover:bg-gray-50' => $cua_ciudad !== $id,
                                ])>
                                    <input type="radio" wire:model.live="cua_ciudad" value="{{ $id }}" class="sr-only">
                                    <i class="fas fa-location-dot text-xs"></i>
                                    <span class="font-medium">{{ $nombre }}</span>
                                    @if ($cua_ciudad === $id)
                                        <i class="fas fa-check ml-auto text-xs"></i>
                                    @endif
                                </label>
                            @endforeach
                        </div>
                        <p class="mt-2 text-xs text-gray-500 flex items-center gap-1.5">
                            <i class="fas fa-circle-info text-gray-400"></i>
                            Se asignará al grupo <b class="text-gray-700">{{ $grupoNombre ?? '—' }}</b> automáticamente.
                        </p>
                    </fieldset>
                </section>

                {{-- Equipos activos (solo edición, lectura) --}}
                @if ($cuadrilla)
                    <section class="bg-white rounded-xl border border-gray-100 shadow-sm p-5">
                        <div class="flex items-center justify-between mb-3">
                            <h2 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                <i class="fas fa-mobile-screen text-gray-400"></i> Equipos asignados
                            </h2>
                            <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">
                                {{ $cuadrilla->equiposActivos->count() }}
                            </span>
                        </div>
                        @forelse ($cuadrilla->equiposActivos as $equipo)
                            <div class="flex items-center justify-between py-2 border-t border-gray-50 first:border-0 text-xs">
                                <span class="text-gray-700 truncate">{{ $equipo->nombre }} <span class="text-gray-400">{{ $equipo->marca }}</span></span>
                                <span class="font-mono text-gray-500 shrink-0 ml-2">{{ $equipo->serie }}</span>
                            </div>
                        @empty
                            <p class="text-xs text-gray-400 italic">Sin equipos asignados.</p>
                        @endforelse
                        <p class="mt-3 text-[11px] text-gray-400">Los equipos se gestionan desde <i>Equipos - Cuadrillas</i>.</p>
                    </section>
                @endif
            </div>

            {{-- ============ Columna derecha: integrantes ============ --}}
            <div class="lg:col-span-2 space-y-5">

                {{-- Integrantes actuales --}}
                <section class="bg-white rounded-xl border border-gray-100 shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-100 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                            <i class="fas fa-users text-gray-400"></i> Integrantes
                            <span class="text-xs font-medium text-red-700 bg-red-50 px-2 py-0.5 rounded-full">{{ count($miembros) }}</span>
                        </h2>
                        @if ($cambios['entran'] || $cambios['salen'])
                            <div class="flex items-center gap-1.5 text-xs">
                                @if ($cambios['entran'])
                                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-medium">+{{ count($cambios['entran']) }}</span>
                                @endif
                                @if ($cambios['salen'])
                                    <span class="px-2 py-0.5 rounded-md bg-red-50 text-red-700 font-medium">−{{ count($cambios['salen']) }}</span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <ul class="divide-y divide-gray-50" wire:loading.class="opacity-60" wire:target="agregar, quitar, descartarCambios">
                        @php
                            $lista = collect([...$miembros, ...$cambios['salen']])
                                ->map(fn($id) => $usuarios[$id] ?? null)->filter()
                                ->sortBy(fn($u) => [in_array($u->id, $cambios['salen']) ? 1 : 0, $u->name]);
                        @endphp
                        @forelse ($lista as $u)
                            @php
                                $sale = in_array($u->id, $cambios['salen']);
                                $nuevo = in_array($u->id, $cambios['entran']);
                            @endphp
                            <li wire:key="miembro-{{ $u->id }}" @class([
                                'px-5 py-3 flex items-center gap-3 transition-colors',
                                'bg-red-50/50' => $sale,
                                'bg-emerald-50/50' => $nuevo,
                            ])>
                                <div @class([
                                    'w-9 h-9 rounded-full flex items-center justify-center text-xs font-bold uppercase shrink-0',
                                    'bg-gray-100 text-gray-400' => $sale,
                                    'bg-emerald-100 text-emerald-700' => $nuevo,
                                    'bg-red-100 text-red-700' => !$sale && !$nuevo,
                                ])>{{ $iniciales($u->name) }}</div>

                                <div class="min-w-0 flex-1">
                                    <p @class(['text-sm font-medium truncate', 'text-gray-400 line-through' => $sale, 'text-gray-900' => !$sale])>
                                        {{ $u->name }}
                                    </p>
                                    <p class="text-xs text-gray-500 truncate">
                                        @if ($u->cedula) <i class="far fa-id-badge mr-0.5"></i>{{ $u->cedula }} · @endif
                                        {{ $u->email }}
                                    </p>
                                </div>

                                <div class="shrink-0 flex items-center gap-2">
                                    @if ($sale)
                                        <span class="hidden sm:inline text-[10px] font-semibold px-1.5 py-0.5 rounded bg-red-100 text-red-700">SE RETIRARÁ</span>
                                        <button type="button" wire:click="agregar({{ $u->id }})"
                                            class="text-xs font-medium text-gray-600 hover:text-gray-900 px-2.5 py-1.5 rounded-lg hover:bg-white border border-transparent hover:border-gray-200 transition">
                                            <i class="fas fa-rotate-left mr-1"></i>Deshacer
                                        </button>
                                    @else
                                        @if ($nuevo)
                                            <span class="hidden sm:inline text-[10px] font-semibold px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700">NUEVO</span>
                                        @elseif (isset($desde[$u->id]))
                                            <span class="hidden sm:inline text-[11px] text-gray-400" title="Fecha de ingreso">
                                                Desde {{ \Illuminate\Support\Carbon::parse($desde[$u->id])->translatedFormat('d M Y') }}
                                            </span>
                                        @endif
                                        <button type="button" wire:click="quitar({{ $u->id }})"
                                            title="Quitar de la cuadrilla" aria-label="Quitar a {{ $u->name }}"
                                            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-400 hover:text-red-600 hover:bg-red-50 transition">
                                            <i class="fas fa-user-minus text-xs"></i>
                                        </button>
                                    @endif
                                </div>
                            </li>
                        @empty
                            <li class="px-5 py-10 text-center">
                                <div class="w-12 h-12 mx-auto rounded-full bg-gray-100 text-gray-400 flex items-center justify-center mb-2">
                                    <i class="fas fa-user-plus"></i>
                                </div>
                                <p class="text-sm font-medium text-gray-700">Esta cuadrilla aún no tiene integrantes</p>
                                <p class="text-xs text-gray-500">Agrégalos desde la lista de colaboradores disponibles.</p>
                            </li>
                        @endforelse
                    </ul>

                    @if ($cambios['salen'])
                        <div class="px-5 py-4 border-t border-red-100 bg-red-50/40 rounded-b-xl">
                            <label for="motivoSalida" class="block text-xs font-medium text-gray-700 mb-1.5">
                                Motivo de salida <span class="text-gray-400 font-normal">(se guarda en el historial)</span>
                            </label>
                            <input id="motivoSalida" type="text" wire:model.blur="motivoSalida" maxlength="255"
                                placeholder="{{ \App\Services\CuadrillaService::MOTIVO_SALIDA_DEFAULT }}"
                                class="w-full text-sm rounded-lg border-gray-300 focus:border-red-500 focus:ring-red-500/20">
                            @error('motivoSalida') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    @endif
                </section>

                {{-- Agregar colaboradores --}}
                <section class="bg-white rounded-xl border border-gray-100 shadow-sm">
                    <div class="px-5 py-4 border-b border-gray-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                <i class="fas fa-user-plus text-gray-400"></i> Colaboradores disponibles
                            </h2>
                            <p class="text-xs text-gray-500">Activos y sin cuadrilla asignada · {{ $disponibles->total() }}</p>
                        </div>
                        <div class="relative w-full sm:w-72">
                            <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-gray-400">
                                <i class="fas fa-search text-xs"></i>
                            </span>
                            <input type="search" wire:model.live.debounce.300ms="searchUsuarios" aria-label="Buscar colaboradores"
                                placeholder="Nombre, cédula o correo…"
                                class="w-full pl-9 pr-8 py-2 text-sm bg-gray-50 border border-gray-200 rounded-lg focus:bg-white focus:ring-2 focus:ring-red-500/20 focus:border-red-500 transition">
                            <span wire:loading.delay wire:target="searchUsuarios"
                                class="absolute inset-y-0 right-0 pr-3 flex items-center text-red-500">
                                <i class="fas fa-circle-notch fa-spin text-xs"></i>
                            </span>
                        </div>
                    </div>

                    <ul class="divide-y divide-gray-50" wire:loading.class="opacity-60"
                        wire:target="searchUsuarios, agregar, gotoPage, nextPage, previousPage">
                        @forelse ($disponibles as $u)
                            <li wire:key="disponible-{{ $u->id }}" class="px-5 py-2.5 flex items-center gap-3 hover:bg-gray-50 transition-colors">
                                <div class="w-8 h-8 rounded-full bg-gray-100 text-gray-500 flex items-center justify-center text-[11px] font-bold uppercase shrink-0">
                                    {{ $iniciales($u->name) }}
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm text-gray-900 truncate">{{ $u->name }}</p>
                                    <p class="text-xs text-gray-500 truncate">
                                        @if ($u->cedula) {{ $u->cedula }} · @endif{{ $u->email }}
                                    </p>
                                </div>
                                <button type="button" wire:click="agregar({{ $u->id }})"
                                    class="shrink-0 inline-flex items-center gap-1.5 text-xs font-medium text-red-700 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-lg transition">
                                    <i class="fas fa-plus text-[10px]"></i> Agregar
                                </button>
                            </li>
                        @empty
                            <li class="px-5 py-8 text-center text-sm text-gray-500">
                                @if (trim($searchUsuarios) !== '')
                                    Sin resultados para “{{ $searchUsuarios }}”.
                                    <button type="button" wire:click="$set('searchUsuarios', '')" class="text-red-600 hover:underline ml-1">Limpiar</button>
                                @else
                                    No hay colaboradores disponibles sin cuadrilla.
                                @endif
                            </li>
                        @endforelse
                    </ul>

                    @if ($disponibles->hasPages())
                        <div class="px-5 py-3 border-t border-gray-100">
                            {{ $disponibles->onEachSide(1)->links(data: ['scrollTo' => false]) }}
                        </div>
                    @endif
                </section>

                {{-- Historial --}}
                @if ($cuadrilla && $cuadrilla->usersHistoricos->isNotEmpty())
                    <section x-data="{ abierto: false }" class="bg-white rounded-xl border border-gray-100 shadow-sm">
                        <button type="button" x-on:click="abierto = !abierto" x-bind:aria-expanded="abierto"
                            class="w-full px-5 py-4 flex items-center justify-between text-left">
                            <span class="text-sm font-semibold text-gray-900 flex items-center gap-2">
                                <i class="fas fa-clock-rotate-left text-gray-400"></i> Historial de integrantes
                                <span class="text-xs font-medium text-gray-500 bg-gray-100 px-2 py-0.5 rounded-full">
                                    {{ $cuadrilla->usersHistoricos->count() }}
                                </span>
                            </span>
                            <i class="fas fa-chevron-down text-xs text-gray-400 transition-transform" x-bind:class="abierto && 'rotate-180'"></i>
                        </button>
                        <div x-show="abierto" x-collapse x-cloak>
                            <ul class="divide-y divide-gray-50 border-t border-gray-100">
                                @foreach ($cuadrilla->usersHistoricos as $h)
                                    <li class="px-5 py-2.5 text-xs flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3">
                                        <span class="font-medium text-gray-700 sm:w-56 truncate">{{ $h->name }}</span>
                                        <span class="text-gray-500 tabular-nums">
                                            {{ \Illuminate\Support\Carbon::parse($h->pivot->fecha_inicio)->format('d/m/Y') }}
                                            → {{ \Illuminate\Support\Carbon::parse($h->pivot->fecha_fin)->format('d/m/Y') }}
                                        </span>
                                        <span class="text-gray-400 truncate sm:ml-auto" title="{{ $h->pivot->motivo_salida }}">
                                            {{ $h->pivot->motivo_salida ?: '—' }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </section>
                @endif
            </div>
        </div>

        {{-- Barra de acción fija --}}
        <div class="sticky bottom-0 z-20 mt-5 -mx-1 px-5 py-3.5 bg-white/95 backdrop-blur border border-gray-200 rounded-xl shadow-lg
                    flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 text-sm min-h-[2rem]">
                @if ($hayCambios)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-medium bg-amber-50 text-amber-700 border border-amber-200">
                        <i class="fas fa-circle text-[6px]"></i> Cambios sin guardar
                    </span>
                    @if ($editando)
                        <button type="button" wire:click="descartarCambios"
                            wire:confirm="¿Descartar los cambios sin guardar?"
                            class="text-xs text-gray-500 hover:text-red-600 hover:underline">Descartar</button>
                    @endif
                @else
                    <span class="text-xs text-gray-400"><i class="fas fa-check mr-1"></i>Sin cambios</span>
                @endif
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.cuadrillas.index') }}"
                    class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg transition">
                    Cancelar
                </a>
                <button type="submit" wire:loading.attr="disabled" wire:target="guardar"
                    @disabled($editando && !$hayCambios)
                    class="inline-flex items-center gap-2 bg-red-600 hover:bg-red-700 text-white text-sm font-medium px-5 py-2.5 rounded-lg shadow-sm transition disabled:opacity-50 disabled:cursor-not-allowed">
                    <i class="fas fa-circle-notch fa-spin text-xs" wire:loading wire:target="guardar"></i>
                    <i class="fas fa-floppy-disk text-xs" wire:loading.remove wire:target="guardar"></i>
                    {{ $editando ? 'Guardar cambios' : 'Crear cuadrilla' }}
                </button>
            </div>
        </div>
    </form>
</div>
