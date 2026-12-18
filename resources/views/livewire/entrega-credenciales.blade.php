<div class="space-y-6"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })">

    {{-- Encabezado --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="flex items-center gap-2 text-xl font-semibold text-gray-900">
                <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                    <i class="fas fa-id-card"></i>
                </span>
                Credenciales corporativas
            </h1>
            <p class="mt-1 text-sm text-gray-500">Registro de entregas, actas para firma y comprobantes firmados.</p>
        </div>
        <button type="button" wire:click="abrirNuevo"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
            <i class="fas fa-plus"></i> Nueva credencial
        </button>
    </div>

    {{-- Resumen --}}
    @php($r = $this->resumen)
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach ([
            ['Total entregadas', $r->total, 'fa-id-card', 'text-indigo-600 bg-indigo-50', ''],
            ['Firmadas', $r->firmadas, 'fa-file-signature', 'text-emerald-600 bg-emerald-50', 'firmada'],
            ['Pendientes de firma', $r->pendientes, 'fa-hourglass-half', 'text-amber-600 bg-amber-50', 'pendiente'],
            ['Este mes', $r->mes, 'fa-calendar-day', 'text-sky-600 bg-sky-50', null],
        ] as [$label, $valor, $icono, $color, $filtro])
            <button type="button" @if (!is_null($filtro)) wire:click="$set('estado', '{{ $filtro }}')" @else disabled @endif
                @class([
                    'flex items-center gap-3 rounded-2xl border bg-white p-4 text-left shadow-sm transition',
                    'hover:border-indigo-200 hover:shadow' => !is_null($filtro),
                    'cursor-default' => is_null($filtro),
                    'border-indigo-300 ring-2 ring-indigo-100' => !is_null($filtro) && $filtro !== '' && $estado === $filtro,
                    'border-gray-100' => !(!is_null($filtro) && $filtro !== '' && $estado === $filtro),
                ])>
                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl {{ $color }}">
                    <i class="fas {{ $icono }}"></i>
                </span>
                <span>
                    <span class="block text-2xl font-semibold tabular-nums text-gray-900">{{ number_format((int) $valor) }}</span>
                    <span class="block text-xs text-gray-500">{{ $label }}</span>
                </span>
            </button>
        @endforeach
    </div>

    {{-- Listado --}}
    <section class="rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-gray-100 p-4 lg:flex-row lg:items-center">
            <div class="relative flex-1">
                <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                <input type="search" wire:model.live.debounce.400ms="search" placeholder="Buscar por colaborador o cédula…"
                    class="w-full rounded-xl border-gray-200 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <select wire:model.live="filtroEmpresa" aria-label="Filtrar por empresa"
                    class="rounded-xl border-gray-200 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todas las empresas</option>
                    @foreach (\App\Models\Actas::EMPRESAS as $emp)
                        <option value="{{ $emp }}">{{ $emp }}</option>
                    @endforeach
                </select>
                <select wire:model.live="estado" aria-label="Filtrar por estado"
                    class="rounded-xl border-gray-200 py-2 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <option value="">Todos los estados</option>
                    <option value="firmada">Firmadas</option>
                    <option value="pendiente">Pendientes de firma</option>
                </select>
                @if ($hayFiltros)
                    <button type="button" wire:click="limpiarFiltros"
                        class="inline-flex items-center gap-1 rounded-xl px-3 py-2 text-sm text-gray-500 transition hover:bg-gray-100 hover:text-gray-700">
                        <i class="fas fa-xmark"></i> Limpiar
                    </button>
                @endif
            </div>
        </div>

        <div class="relative">
            {{-- Indicador de carga --}}
            <div wire:loading.flex wire:target="search, filtroEmpresa, estado, limpiarFiltros, gotoPage, nextPage, previousPage, eliminar"
                class="absolute inset-0 z-10 items-center justify-center bg-white/60 backdrop-blur-[1px]">
                <i class="fas fa-circle-notch fa-spin text-2xl text-indigo-500"></i>
            </div>

            {{-- Tabla (escritorio) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="w-full text-left text-sm text-gray-600">
                    <thead class="bg-gray-50/70 text-xs font-semibold uppercase tracking-wide text-gray-500">
                        <tr>
                            <th class="px-4 py-3">Colaborador</th>
                            <th class="px-4 py-3">Empresa / Contrato</th>
                            <th class="px-4 py-3 text-center">Sangre</th>
                            <th class="px-4 py-3">Entrega</th>
                            <th class="px-4 py-3">Estado</th>
                            <th class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @forelse ($actas as $acta)
                            <tr wire:key="acta-{{ $acta->id }}" class="transition-colors hover:bg-gray-50/60">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        @include('livewire.partials.credencial-foto', ['acta' => $acta])
                                        <div class="min-w-0">
                                            <p class="truncate font-medium text-gray-900">{{ $acta->user?->name ?? 'Colaborador eliminado' }}</p>
                                            <p class="text-xs text-gray-400">{{ $acta->user?->cedula ?? '—' }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @include('livewire.partials.credencial-empresa', ['empresa' => $acta->empresa])
                                    <p class="mt-1 text-xs text-gray-500">{{ $acta->tipoContrato?->name ?? 'Sin contrato' }}</p>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <span class="inline-flex min-w-[2.5rem] justify-center rounded-full bg-rose-50 px-2 py-0.5 text-xs font-bold text-rose-600">
                                        {{ $acta->tipo_sangre ?: '—' }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3">
                                    <p class="text-gray-900">{{ ($acta->fecha_entrega ?? $acta->created_at)->format('d/m/Y') }}</p>
                                    <p class="text-xs text-gray-400">{{ $acta->created_at->diffForHumans() }}</p>
                                </td>
                                <td class="px-4 py-3">
                                    @include('livewire.partials.credencial-estado', ['acta' => $acta])
                                </td>
                                <td class="px-4 py-3">
                                    @include('livewire.partials.credencial-acciones', ['acta' => $acta])
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">@include('livewire.partials.credencial-vacio')</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Tarjetas (móvil) --}}
            <ul class="divide-y divide-gray-100 md:hidden">
                @forelse ($actas as $acta)
                    <li wire:key="acta-movil-{{ $acta->id }}" class="space-y-3 p-4">
                        <div class="flex items-start gap-3">
                            @include('livewire.partials.credencial-foto', ['acta' => $acta])
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-medium text-gray-900">{{ $acta->user?->name ?? 'Colaborador eliminado' }}</p>
                                <p class="text-xs text-gray-400">{{ $acta->user?->cedula ?? '—' }} · {{ ($acta->fecha_entrega ?? $acta->created_at)->format('d/m/Y') }}</p>
                            </div>
                            @include('livewire.partials.credencial-estado', ['acta' => $acta])
                        </div>
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            @include('livewire.partials.credencial-empresa', ['empresa' => $acta->empresa])
                            <span class="rounded-full bg-gray-100 px-2 py-0.5 text-gray-600">{{ $acta->tipoContrato?->name ?? 'Sin contrato' }}</span>
                            <span class="rounded-full bg-rose-50 px-2 py-0.5 font-bold text-rose-600">{{ $acta->tipo_sangre ?: '—' }}</span>
                        </div>
                        @include('livewire.partials.credencial-acciones', ['acta' => $acta, 'movil' => true])
                    </li>
                @empty
                    <li>@include('livewire.partials.credencial-vacio')</li>
                @endforelse
            </ul>
        </div>

        @if ($actas->hasPages())
            <div class="rounded-b-2xl border-t border-gray-100 bg-gray-50/50 px-4 py-3">{{ $actas->links() }}</div>
        @endif
    </section>

    {{-- Modal: nueva credencial (2 pasos) --}}
    <x-dialog-modal wire:model="modalNuevo" maxWidth="2xl">
        <x-slot name="title">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <h3 class="text-base font-semibold text-gray-900">Nueva credencial</h3>
                    <ol class="mt-2 flex items-center gap-2 text-xs">
                        @foreach (['Colaborador', 'Datos de la credencial'] as $i => $paso)
                            @php($activo = $i === ($colaboradorId ? 1 : 0))
                            @php($hecho = $i === 0 && $colaboradorId)
                            <li class="flex items-center gap-2">
                                <span @class([
                                    'inline-flex h-5 w-5 items-center justify-center rounded-full text-[10px] font-bold',
                                    'bg-indigo-600 text-white' => $activo,
                                    'bg-emerald-500 text-white' => $hecho,
                                    'bg-gray-200 text-gray-500' => !$activo && !$hecho,
                                ])>
                                    @if ($hecho)<i class="fas fa-check"></i>@else{{ $i + 1 }}@endif
                                </span>
                                <span @class(['font-medium', 'text-gray-900' => $activo, 'text-gray-400' => !$activo])>{{ $paso }}</span>
                                @if (!$loop->last)<i class="fas fa-chevron-right text-[10px] text-gray-300"></i>@endif
                            </li>
                        @endforeach
                    </ol>
                </div>
                <button type="button" wire:click="cerrarNuevo" class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600" aria-label="Cerrar">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>
        </x-slot>

        <x-slot name="content">
            @if (!$colaboradorId)
                {{-- Paso 1: elegir colaborador --}}
                <div class="space-y-3">
                    <div class="relative">
                        <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-sm text-gray-400"></i>
                        <input type="search" wire:model.live.debounce.400ms="searchColaboradores" placeholder="Buscar por nombre o cédula…" autofocus
                            class="w-full rounded-xl border-gray-200 py-2 pl-9 pr-3 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    <div class="relative max-h-80 overflow-y-auto rounded-xl border border-gray-100">
                        <div wire:loading.flex wire:target="searchColaboradores, gotoPage, nextPage, previousPage"
                            class="absolute inset-0 z-10 items-center justify-center bg-white/60">
                            <i class="fas fa-circle-notch fa-spin text-indigo-500"></i>
                        </div>
                        <ul class="divide-y divide-gray-100">
                            @forelse ($this->colaboradores as $c)
                                <li wire:key="colab-{{ $c->id }}">
                                    <button type="button" wire:click="seleccionarColaborador({{ $c->id }})"
                                        class="flex w-full items-center gap-3 px-3 py-2.5 text-left transition hover:bg-indigo-50/60">
                                        <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-gray-100 text-xs font-semibold uppercase text-gray-600">
                                            {{ mb_substr($c->name, 0, 1) }}
                                        </span>
                                        <span class="min-w-0 flex-1">
                                            <span class="block truncate text-sm font-medium text-gray-900">{{ $c->name }}</span>
                                            <span class="block text-xs text-gray-400">{{ $c->cedula ?: 'Sin cédula' }}</span>
                                        </span>
                                        @if ($c->actas_credencial_count)
                                            <span class="rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                                title="Este colaborador ya recibió credencial">
                                                {{ $c->actas_credencial_count }} previa(s)
                                            </span>
                                        @endif
                                        <i class="fas fa-chevron-right text-xs text-gray-300"></i>
                                    </button>
                                </li>
                            @empty
                                <li class="px-3 py-8 text-center text-sm text-gray-400">
                                    <i class="fas fa-user-slash mb-2 block text-2xl"></i>
                                    No se encontraron colaboradores.
                                </li>
                            @endforelse
                        </ul>
                    </div>

                    @if ($this->colaboradores->hasPages())
                        <div class="text-xs">{{ $this->colaboradores->links(data: ['scrollTo' => false]) }}</div>
                    @endif

                    {{-- Crear colaborador nuevo --}}
                    <div class="rounded-xl border border-dashed border-gray-200">
                        <button type="button" wire:click="toggleCrearColaborador"
                            class="flex w-full items-center justify-between px-4 py-3 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50/50">
                            <span><i class="fas fa-user-plus mr-2"></i>¿No está en la lista? Registrar colaborador nuevo</span>
                            <i @class(['fas fa-chevron-down text-xs transition', 'rotate-180' => $creandoColaborador])></i>
                        </button>
                        @if ($creandoColaborador)
                            <form wire:submit="crearColaborador" class="space-y-3 border-t border-dashed border-gray-200 p-4">
                                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    <div>
                                        <label for="nuevo_nombre" class="mb-1 block text-xs font-medium text-gray-600">Nombre completo</label>
                                        <input id="nuevo_nombre" type="text" wire:model="nuevo_nombre"
                                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @error('nuevo_nombre') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                    <div>
                                        <label for="nuevo_cedula" class="mb-1 block text-xs font-medium text-gray-600">Cédula</label>
                                        <input id="nuevo_cedula" type="text" inputmode="numeric" wire:model="nuevo_cedula"
                                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                                        @error('nuevo_cedula') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                    </div>
                                </div>
                                <div class="flex items-center justify-between gap-3">
                                    <p class="text-xs text-gray-400">Se le asignará un correo corporativo automáticamente.</p>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="crearColaborador"
                                        class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-medium text-white transition hover:bg-indigo-700 disabled:opacity-60">
                                        <i wire:loading wire:target="crearColaborador" class="fas fa-circle-notch fa-spin"></i>
                                        Guardar y continuar
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                </div>
            @else
                {{-- Paso 2: datos de la credencial --}}
                @php($col = $this->colaborador)
                <form id="form-credencial" wire:submit="guardar" class="space-y-5">
                    <div class="flex items-center gap-3 rounded-xl bg-indigo-50/60 p-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold uppercase text-white">
                            {{ mb_substr($col?->name ?? '?', 0, 1) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-medium text-gray-900">{{ $col?->name }}</p>
                            <p class="text-xs text-gray-500">
                                {{ $col?->cedula ?: 'Sin cédula' }}
                                @if ($col?->actas_credencial_count)
                                    · <span class="font-medium text-amber-700">ya tiene {{ $col->actas_credencial_count }} credencial(es) registrada(s)</span>
                                @endif
                            </p>
                        </div>
                        <button type="button" wire:click="cambiarColaborador" class="text-xs font-medium text-indigo-600 hover:underline">Cambiar</button>
                    </div>
                    @error('colaboradorId') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror

                    <div>
                        <span class="mb-2 block text-sm font-medium text-gray-700">Empresa</span>
                        <div class="grid grid-cols-2 gap-2">
                            @foreach (\App\Models\Actas::EMPRESAS as $emp)
                                <label wire:key="emp-{{ $emp }}" @class([
                                    'flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-sm font-medium transition',
                                    'border-indigo-500 bg-indigo-50 text-indigo-700 ring-1 ring-indigo-500' => $empresa === $emp,
                                    'border-gray-200 text-gray-600 hover:border-gray-300' => $empresa !== $emp,
                                ])>
                                    <input type="radio" wire:model.live="empresa" value="{{ $emp }}" class="sr-only">
                                    <i class="fas fa-building"></i> {{ $emp }}
                                </label>
                            @endforeach
                        </div>
                        @error('empresa') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <span class="mb-2 block text-sm font-medium text-gray-700">Tipo de sangre</span>
                        <div class="grid grid-cols-4 gap-2 sm:grid-cols-8">
                            @foreach (\App\Models\Actas::TIPOS_SANGRE as $ts)
                                <label wire:key="ts-{{ $ts }}" @class([
                                    'flex cursor-pointer items-center justify-center rounded-lg border py-2 text-sm font-bold transition',
                                    'border-rose-500 bg-rose-50 text-rose-600 ring-1 ring-rose-500' => $tipo_sangre === $ts,
                                    'border-gray-200 text-gray-600 hover:border-gray-300' => $tipo_sangre !== $ts,
                                ])>
                                    <input type="radio" wire:model.live="tipo_sangre" value="{{ $ts }}" class="sr-only">
                                    {{ $ts }}
                                </label>
                            @endforeach
                        </div>
                        @error('tipo_sangre') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="tipo_contrato_id" class="mb-1 block text-sm font-medium text-gray-700">Tipo de contrato</label>
                        <select id="tipo_contrato_id" wire:model="tipo_contrato_id"
                            class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Seleccione un tipo de contrato</option>
                            @foreach ($this->tiposContratos as $contrato)
                                <option value="{{ $contrato->id }}">{{ $contrato->name }}</option>
                            @endforeach
                        </select>
                        @error('tipo_contrato_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <span class="mb-1 block text-sm font-medium text-gray-700">Foto para la credencial <span class="font-normal text-gray-400">(opcional)</span></span>
                        <div class="flex items-center gap-4">
                            <div class="flex h-20 w-20 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-gray-200 bg-gray-50">
                                @if ($imagen && !$errors->has('imagen') && method_exists($imagen, 'isPreviewable') && $imagen->isPreviewable())
                                    <img src="{{ $imagen->temporaryUrl() }}" alt="Vista previa" class="h-full w-full object-cover">
                                @else
                                    <i class="fas fa-user text-2xl text-gray-300"></i>
                                @endif
                            </div>
                            <div class="flex-1">
                                <label class="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                                    <i class="fas fa-camera"></i> {{ $imagen ? 'Cambiar foto' : 'Seleccionar foto' }}
                                    <input type="file" wire:model="imagen" accept="image/*" class="sr-only">
                                </label>
                                @if ($imagen)
                                    <button type="button" wire:click="$set('imagen', null)" class="ml-2 text-xs text-gray-500 hover:text-rose-600">Quitar</button>
                                @endif
                                <p wire:loading wire:target="imagen" class="mt-1 text-xs text-indigo-600"><i class="fas fa-circle-notch fa-spin"></i> Cargando imagen…</p>
                                <p class="mt-1 text-xs text-gray-400">JPG o PNG, máx. 12 MB. Se comprime automáticamente.</p>
                                @error('imagen') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>
                </form>
            @endif
        </x-slot>

        <x-slot name="footer">
            <div class="flex w-full items-center justify-end gap-3">
                <x-secondary-button wire:click="cerrarNuevo">Cancelar</x-secondary-button>
                @if ($colaboradorId)
                    <button type="submit" form="form-credencial" wire:loading.attr="disabled" wire:target="guardar, imagen"
                        class="inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-700 disabled:opacity-60">
                        <i wire:loading.remove wire:target="guardar" class="fas fa-check"></i>
                        <i wire:loading wire:target="guardar" class="fas fa-circle-notch fa-spin"></i>
                        Registrar credencial
                    </button>
                @endif
            </div>
        </x-slot>
    </x-dialog-modal>

    {{-- Modal: subir comprobante firmado --}}
    <x-dialog-modal wire:model="modalFirma" maxWidth="lg">
        <x-slot name="title">
            <h3 class="text-base font-semibold text-gray-900">
                {{ $this->actaFirma?->firmada ? 'Reemplazar comprobante firmado' : 'Subir comprobante firmado' }}
            </h3>
            @if ($this->actaFirma)
                <p class="mt-1 text-sm text-gray-500">{{ $this->actaFirma->user?->name }}</p>
            @endif
        </x-slot>

        <x-slot name="content">
            @if ($actaFirmaId)
                <form id="form-firma" wire:submit="guardarFirma" class="space-y-3">
                    <label x-data="{ sobre: false }"
                        x-on:dragover.prevent="sobre = true" x-on:dragleave.prevent="sobre = false" x-on:drop="sobre = false"
                        :class="sobre ? 'border-indigo-400 bg-indigo-50' : 'border-gray-300 hover:border-gray-400'"
                        class="relative flex cursor-pointer flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed px-4 py-8 text-center transition">
                        <input type="file" wire:model="archivo" accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx"
                            class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                        @if ($archivo && !$errors->has('archivo'))
                            <i class="fas fa-file-circle-check text-3xl text-emerald-500"></i>
                            <span class="text-sm font-medium text-gray-800">{{ $archivo->getClientOriginalName() }}</span>
                            <span class="text-xs text-gray-400">{{ number_format($archivo->getSize() / 1024, 0) }} KB · clic para cambiar</span>
                        @else
                            <i class="fas fa-cloud-arrow-up text-3xl text-gray-400"></i>
                            <span class="text-sm font-medium text-gray-700">Arrastra el archivo o haz clic para seleccionarlo</span>
                            <span class="text-xs text-gray-400">PDF, imagen o Word · máx. 12 MB</span>
                        @endif
                    </label>
                    <p wire:loading wire:target="archivo" class="text-xs text-indigo-600"><i class="fas fa-circle-notch fa-spin"></i> Subiendo archivo…</p>
                    @error('archivo') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                    @if ($this->actaFirma?->firmada)
                        <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">
                            <i class="fas fa-triangle-exclamation mr-1"></i> El comprobante actual será reemplazado.
                        </p>
                    @endif
                </form>
            @endif
        </x-slot>

        <x-slot name="footer">
            <div class="flex w-full items-center justify-end gap-3">
                <x-secondary-button wire:click="cerrarFirma">Cancelar</x-secondary-button>
                <button type="submit" form="form-firma" wire:loading.attr="disabled" wire:target="guardarFirma, archivo"
                    class="inline-flex items-center gap-2 rounded-md bg-indigo-600 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition hover:bg-indigo-700 disabled:opacity-60">
                    <i wire:loading wire:target="guardarFirma" class="fas fa-circle-notch fa-spin"></i>
                    Guardar
                </button>
            </div>
        </x-slot>
    </x-dialog-modal>
</div>
