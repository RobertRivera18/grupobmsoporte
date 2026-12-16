<div class="relative" x-data="{ abierto: false, activo: -1 }" x-on:click.outside="abierto = false">
    <input type="hidden" name="{{ $name }}" value="{{ $empleadoId }}">

    @if ($this->empleado)
        <div class="flex items-center gap-3 rounded-lg border border-indigo-200 bg-indigo-50/60 px-3 py-2">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-sm font-semibold text-white">
                {{ mb_strtoupper(mb_substr($this->empleado->name, 0, 1)) }}
            </span>
            <div class="min-w-0 flex-1">
                <p class="truncate text-sm font-semibold text-gray-900">{{ $this->empleado->name }}</p>
                <p class="text-xs text-gray-500">C.I. {{ $this->empleado->cedula ?? '—' }}</p>
            </div>
            <button type="button" wire:click="limpiarEmpleado" title="Cambiar colaborador"
                class="rounded-lg p-2 text-gray-400 transition hover:bg-white hover:text-rose-600">
                <i class="fas fa-xmark"></i>
            </button>
        </div>
    @else
        <div class="relative">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                <i class="fas fa-user text-xs"></i>
            </span>
            <input type="search" wire:model.live.debounce.300ms="search" autocomplete="off"
                placeholder="Nombre o cédula del colaborador…" aria-label="Buscar colaborador"
                x-on:focus="abierto = true" x-on:input="abierto = true; activo = -1"
                x-on:keydown.arrow-down.prevent="activo = Math.min(activo + 1, $refs.lista ? $refs.lista.children.length - 1 : -1)"
                x-on:keydown.arrow-up.prevent="activo = Math.max(activo - 1, 0)"
                x-on:keydown.enter.prevent="$refs.lista?.children[activo]?.click()"
                x-on:keydown.escape="abierto = false"
                @class([
                    'w-full rounded-lg py-2 pl-9 pr-8 text-sm shadow-sm',
                    'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500' => !$invalido,
                    'border-rose-400 focus:border-rose-500 focus:ring-rose-500' => $invalido,
                ])>
            <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 flex items-center pr-3 text-indigo-500">
                <i class="fas fa-circle-notch fa-spin text-xs"></i>
            </span>
        </div>

        @if (mb_strlen(trim($search)) >= 2)
            <div x-show="abierto" x-transition.opacity
                class="absolute z-30 mt-1 max-h-64 w-full overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                @if ($this->empleados->isNotEmpty())
                    <ul x-ref="lista" role="listbox">
                        @foreach ($this->empleados as $i => $user)
                            <li role="option" wire:key="emp-{{ $user->id }}"
                                wire:click="seleccionarEmpleado({{ $user->id }})"
                                :class="activo === {{ $i }} ? 'bg-indigo-50' : ''"
                                class="flex cursor-pointer items-center justify-between gap-3 px-3 py-2 text-sm hover:bg-indigo-50">
                                <span class="truncate text-gray-800">{{ $user->name }}</span>
                                <span class="shrink-0 text-xs tabular-nums text-gray-400">{{ $user->cedula }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="px-3 py-2 text-sm text-gray-500">Sin coincidencias para «{{ $search }}».</p>
                @endif
            </div>
        @endif
    @endif
</div>
