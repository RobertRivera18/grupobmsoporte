<section class="space-y-4"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })"
    x-on:resultado-correos.window="Swal.fire({ icon: $event.detail.icon, title: $event.detail.title, html: $event.detail.html, confirmButtonText: 'Entendido', confirmButtonColor: '#4f46e5' })">

    @php($puedeGestionar = auth()->user()->can('create', \App\Models\AuditoriaProceso::class))

    <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Procesos auditados</h2>
            <p class="text-sm text-gray-500">Cada proceso asigna un auditor y los requisitos ISO a evaluar en un área.</p>
        </div>
        @if ($puedeGestionar && !$formAbierto)
            <button type="button" wire:click="nuevo"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                <i class="fas fa-plus"></i> Agregar proceso
            </button>
        @endif
    </div>

    {{-- Formulario --}}
    @if ($puedeGestionar && $formAbierto)
        <form wire:submit="guardar" class="overflow-hidden rounded-2xl border border-indigo-100 bg-white shadow-sm"
            x-data="{
                sel: $wire.entangle('normas'),
                q: '',
                coincide(texto) { return !this.q || texto.toLowerCase().includes(this.q.toLowerCase()) },
                todos(ids) { return ids.every(id => this.sel.includes(id)) },
                alternar(ids) {
                    this.sel = this.todos(ids)
                        ? this.sel.filter(id => !ids.includes(id))
                        : [...new Set([...this.sel, ...ids])];
                },
            }">
            <div class="flex items-center justify-between border-b border-indigo-100 bg-indigo-50/60 px-5 py-3">
                <h3 class="text-sm font-semibold text-indigo-900">
                    <i class="fas {{ $editandoId ? 'fa-pen' : 'fa-plus-circle' }} mr-1"></i>
                    {{ $editandoId ? 'Editar proceso' : 'Nuevo proceso' }}
                </h3>
                <button type="button" wire:click="cancelar" class="rounded-lg p-1.5 text-indigo-400 hover:bg-indigo-100 hover:text-indigo-700" aria-label="Cerrar">
                    <i class="fas fa-xmark"></i>
                </button>
            </div>

            <div class="space-y-5 p-5">
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div>
                        <label for="area_id" class="mb-1 block text-sm font-medium text-gray-700">Área</label>
                        <select id="area_id" wire:model.live="area_id"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Seleccione un área</option>
                            @foreach ($this->areas as $area)
                                @php($usada = in_array($area->id, $this->areasUsadas))
                                <option value="{{ $area->id }}" @disabled($usada)>{{ $area->nombre }}{{ $usada ? ' (ya asignada)' : '' }}</option>
                            @endforeach
                        </select>
                        @error('area_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="auditor_id" class="mb-1 block text-sm font-medium text-gray-700">Auditor</label>
                        <select id="auditor_id" wire:model="auditor_id"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Seleccione auditor</option>
                            @foreach ($this->auditores as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                        @error('auditor_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="responsable_id" class="mb-1 block text-sm font-medium text-gray-700">
                            Responsable del área
                            <span wire:loading wire:target="area_id" class="text-xs font-normal text-indigo-500"><i class="fas fa-circle-notch fa-spin"></i></span>
                        </label>
                        <select id="responsable_id" wire:model="responsable_id"
                            class="w-full rounded-xl border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                            <option value="">Seleccione responsable</option>
                            @foreach ($this->responsables as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1 text-[11px] text-gray-400">Se propone el responsable registrado en el área.</p>
                        @error('responsable_id') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                    </div>
                </div>

                {{-- Requisitos ISO --}}
                <div>
                    <div class="mb-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-sm font-medium text-gray-700">
                            Requisitos ISO 9001
                            <span class="ml-1 rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-semibold text-indigo-700" x-text="sel.length + ' seleccionado(s)'"></span>
                        </span>
                        <div class="flex items-center gap-2">
                            <div class="relative">
                                <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-xs text-gray-400"></i>
                                <input type="search" x-model="q" placeholder="Filtrar requisitos…"
                                    class="w-full rounded-lg border-gray-200 py-1.5 pl-8 pr-2 text-xs focus:border-indigo-500 focus:ring-indigo-500 sm:w-56">
                            </div>
                            <button type="button" x-show="sel.length" x-on:click="sel = []" class="text-xs text-gray-500 hover:text-rose-600">Quitar todos</button>
                        </div>
                    </div>

                    <div class="max-h-96 space-y-3 overflow-y-auto rounded-xl border border-gray-200 bg-gray-50/60 p-3">
                        @foreach ($this->capitulos as $cap)
                            @php($ids = $cap['normas']->pluck('id')->map(fn ($i) => (string) $i)->values())
                            @php($textoCap = mb_strtolower($cap['titulo'] . ' ' . $cap['normas']->map(fn ($n) => $n->codigo . ' ' . $n->descripcion)->implode(' ')))
                            <div wire:key="cap-{{ $cap['capitulo'] }}" x-show="coincide(@js($textoCap))" class="rounded-lg border border-gray-200 bg-white">
                                <div class="flex items-center justify-between gap-2 border-b border-gray-100 px-3 py-2">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-gray-600">
                                        {{ $cap['capitulo'] }}. {{ $cap['titulo'] }}
                                    </p>
                                    <button type="button" x-on:click="alternar(@js($ids))"
                                        class="shrink-0 text-[11px] font-medium text-indigo-600 hover:underline"
                                        x-text="todos(@js($ids)) ? 'Quitar capítulo' : 'Todo el capítulo'"></button>
                                </div>
                                <div class="grid grid-cols-1 gap-1 p-2 sm:grid-cols-2">
                                    @foreach ($cap['normas'] as $norma)
                                        <label wire:key="norma-{{ $norma->id }}" x-show="coincide(@js($norma->codigo . ' ' . $norma->descripcion . ' ' . $cap['titulo']))"
                                            class="flex cursor-pointer items-start gap-2 rounded-md px-2 py-1.5 text-sm transition hover:bg-indigo-50"
                                            :class="sel.includes('{{ $norma->id }}') && 'bg-indigo-50'">
                                            <input type="checkbox" value="{{ $norma->id }}" x-model="sel"
                                                class="mt-0.5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                            <span>
                                                <span class="font-semibold text-gray-800">{{ $norma->codigo }}</span>
                                                <span class="text-gray-600">{{ $norma->descripcion }}</span>
                                            </span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                    @error('normas') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="flex justify-end gap-3 border-t border-gray-100 bg-gray-50 px-5 py-3">
                <button type="button" wire:click="cancelar" class="rounded-xl px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100">Cancelar</button>
                <button type="submit" wire:loading.attr="disabled" wire:target="guardar"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-5 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60">
                    <i wire:loading.remove wire:target="guardar" class="fas fa-check"></i>
                    <i wire:loading wire:target="guardar" class="fas fa-circle-notch fa-spin"></i>
                    {{ $editandoId ? 'Guardar cambios' : 'Crear proceso' }}
                </button>
            </div>
        </form>
    @endif

    {{-- Envío en curso (el correo se envía en la misma petición) --}}
    <div wire:loading.flex wire:target="reenviar" role="status" class="fixed inset-0 z-50 items-center justify-center bg-gray-900/50">
        <div class="flex items-center gap-3 rounded-2xl bg-white px-6 py-4 text-sm font-medium text-gray-900 shadow-sm">
            <i class="fas fa-circle-notch fa-spin text-indigo-500"></i> Enviando correos…
        </div>
    </div>

    {{-- Listado --}}
    <div class="relative overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div wire:loading.flex wire:target="eliminar" class="absolute inset-0 z-10 items-center justify-center bg-white/60">
            <i class="fas fa-circle-notch fa-spin text-2xl text-indigo-500"></i>
        </div>

        <ul class="divide-y divide-gray-100">
            @forelse ($this->procesos as $proceso)
                <li wire:key="proceso-{{ $proceso->id }}" @class(['p-4 transition sm:px-5', 'bg-indigo-50/40' => $editandoId === $proceso->id])>
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center">
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="font-semibold text-gray-900">{{ $proceso->area?->nombre ?? 'Área eliminada' }}</p>
                                @if ($proceso->tiene_informe)
                                    <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-medium text-emerald-700">
                                        <i class="fas fa-file-circle-check text-[10px]"></i> Informe emitido
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">
                                        <i class="fas fa-hourglass-half text-[10px]"></i> Sin informe
                                    </span>
                                @endif
                            </div>
                            <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-gray-500">
                                <span><i class="fas fa-user-check mr-1 text-gray-400"></i>Auditor: <b class="font-medium text-gray-700">{{ $proceso->auditor?->name ?? '—' }}</b>
                                    @if ($puedeGestionar)
                                        <span class="ml-1 text-[11px]">@include('livewire.partials.auditoria-correo', ['correo' => $this->correos["{$proceso->id}-auditor-{$proceso->auditor_id}"] ?? null])</span>
                                    @endif
                                </span>
                                <span><i class="fas fa-user-tie mr-1 text-gray-400"></i>Responsable: <b class="font-medium text-gray-700">{{ $proceso->responsable?->name ?? '—' }}</b>
                                    @if ($puedeGestionar)
                                        <span class="ml-1 text-[11px]">@include('livewire.partials.auditoria-correo', ['correo' => $this->correos["{$proceso->id}-responsable-{$proceso->responsable_id}"] ?? null])</span>
                                    @endif
                                </span>
                            </div>
                            <div class="mt-2 flex flex-wrap gap-1" x-data="{ todo: false }">
                                @foreach ($proceso->normas as $norma)
                                    <span @if ($loop->index >= 8) x-show="todo" x-cloak @endif title="{{ $norma->descripcion }}"
                                        class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600">{{ $norma->codigo }}</span>
                                @endforeach
                                @if ($proceso->normas->count() > 8)
                                    <button type="button" x-on:click="todo = !todo" class="text-[11px] font-medium text-indigo-600 hover:underline"
                                        x-text="todo ? 'ver menos' : @js('+' . ($proceso->normas->count() - 8) . ' más')"></button>
                                @endif
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center gap-1">
                            @can('view', $proceso)
                                <a href="{{ route('admin.auditorias.procesos.detalle', [$this->auditoria, $proceso]) }}"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                    <i class="fas fa-file-pen"></i> {{ $proceso->tiene_informe ? 'Ver informe' : 'Redactar informe' }}
                                </a>
                            @endcan
                            @if ($puedeGestionar)
                                @if ($this->auditoria->estado !== 'cerrada')
                                    <button type="button" title="Reenviar notificación" aria-label="Reenviar notificación"
                                        wire:loading.attr="disabled" wire:target="reenviar({{ $proceso->id }})"
                                        x-on:click="Swal.fire({
                                            title: '¿Reenviar la notificación?',
                                            html: @js('Se avisará por correo y en el sistema a <b>' . e($proceso->auditor?->name) . '</b> (auditor) y <b>' . e($proceso->responsable?->name) . '</b> (responsable).'),
                                            icon: 'question',
                                            showCancelButton: true,
                                            confirmButtonText: 'Reenviar',
                                            cancelButtonText: 'Cancelar',
                                            confirmButtonColor: '#4f46e5',
                                            reverseButtons: true,
                                        }).then((r) => { if (r.isConfirmed) $wire.reenviar({{ $proceso->id }}) })"
                                        class="rounded-lg p-2 text-gray-400 transition hover:bg-indigo-50 hover:text-indigo-600 disabled:opacity-60">
                                        <span wire:loading.remove wire:target="reenviar({{ $proceso->id }})"><i class="fas fa-paper-plane text-xs"></i></span>
                                        <span wire:loading wire:target="reenviar({{ $proceso->id }})"><i class="fas fa-circle-notch fa-spin text-xs"></i></span>
                                    </button>
                                @endif
                                <button type="button" wire:click="editar({{ $proceso->id }})" title="Editar proceso"
                                    class="rounded-lg p-2 text-gray-400 transition hover:bg-gray-100 hover:text-gray-700">
                                    <i class="fas fa-pen text-xs"></i>
                                </button>
                            @endif
                            @can('delete', $proceso)
                                <button type="button" title="Eliminar proceso"
                                    x-on:click="Swal.fire({
                                        title: '¿Eliminar este proceso?',
                                        html: @js('Área <b>' . e($proceso->area?->nombre) . '</b>.' . ($proceso->tiene_informe ? '<br><small>También se eliminará su informe y hallazgos.</small>' : '')),
                                        icon: 'warning',
                                        showCancelButton: true,
                                        confirmButtonText: 'Sí, eliminar',
                                        cancelButtonText: 'Cancelar',
                                        confirmButtonColor: '#e11d48',
                                        reverseButtons: true,
                                    }).then((r) => { if (r.isConfirmed) $wire.eliminar({{ $proceso->id }}) })"
                                    class="rounded-lg p-2 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600">
                                    <i class="fas fa-trash text-xs"></i>
                                </button>
                            @endcan
                        </div>
                    </div>
                </li>
            @empty
                <li class="px-6 py-12 text-center text-gray-400">
                    <i class="fas fa-sitemap mb-2 text-3xl"></i>
                    <p class="text-sm">Aún no hay procesos en esta auditoría.</p>
                    @if ($puedeGestionar && !$formAbierto)
                        <button type="button" wire:click="nuevo" class="mt-2 text-sm font-medium text-indigo-600 hover:underline">Agregar el primero</button>
                    @endif
                </li>
            @endforelse
        </ul>
    </div>
</section>
