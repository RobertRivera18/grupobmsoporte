<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Auditorías', 'url' => route('admin.auditorias.index')],
    ['name' => 'Auditoría ' . $auditoria->anio],
]">
    @php
        $estilos = [
            'violet'  => ['badge' => 'bg-violet-50 text-violet-700 ring-violet-200',  'dot' => 'bg-violet-500',  'activo' => 'bg-violet-600 text-white ring-violet-600'],
            'amber'   => ['badge' => 'bg-amber-50 text-amber-700 ring-amber-200',     'dot' => 'bg-amber-500',   'activo' => 'bg-amber-500 text-white ring-amber-500'],
            'emerald' => ['badge' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'dot' => 'bg-emerald-500', 'activo' => 'bg-emerald-600 text-white ring-emerald-600'],
            'gray'    => ['badge' => 'bg-gray-100 text-gray-600 ring-gray-200',       'dot' => 'bg-gray-400',    'activo' => 'bg-gray-600 text-white ring-gray-600'],
        ];
        $actual = $estilos[$auditoria->estado_color] ?? $estilos['gray'];
        $claves = array_keys(\App\Models\Auditoria::ESTADOS);
        $posicion = array_search($auditoria->estado, $claves, true);
        $puedeEditar = auth()->user()->can('update', $auditoria);
    @endphp

    @can('update', $auditoria)
        <x-slot name="action">
            <a href="{{ route('admin.auditorias.edit', $auditoria) }}"
                class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                <i class="fas fa-pen text-xs"></i> Editar período
            </a>
        </x-slot>
    @endcan

    <div class="space-y-6">
        {{-- Cabecera --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl font-bold tracking-tight text-gray-900">Auditoría interna {{ $auditoria->anio }}</h1>
                        <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium ring-1 {{ $actual['badge'] }}">
                            <span class="h-1.5 w-1.5 rounded-full {{ $actual['dot'] }}"></span> {{ $auditoria->estado_label }}
                        </span>
                    </div>
                    <p class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-gray-500">
                        <span><i class="fas fa-calendar-days mr-1 text-gray-400"></i>{{ $auditoria->periodo }}</span>
                        @if ($auditoria->fecha_inicio && $auditoria->fecha_fin)
                            <span><i class="fas fa-clock mr-1 text-gray-400"></i>{{ $auditoria->fecha_inicio->diffInDays($auditoria->fecha_fin) + 1 }} día(s)</span>
                        @endif
                    </p>
                </div>

                {{-- Flujo de estados --}}
                <div x-data="{ pendiente: null, etiquetas: @js(collect(\App\Models\Auditoria::ESTADOS)->map->label) }">
                    <ol class="flex items-center gap-1">
                        @foreach (\App\Models\Auditoria::ESTADOS as $clave => $cfg)
                            @php($i = $loop->index)
                            @php($e = $estilos[$cfg['color']])
                            <li class="flex items-center gap-1">
                                @php($clicable = $puedeEditar && $clave !== $auditoria->estado)
                                <button type="button" @if ($clicable) x-on:click="pendiente = '{{ $clave }}'" title="Cambiar a {{ $cfg['label'] }}" @endif
                                    @disabled(!$clicable)
                                    @class([
                                        'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium ring-1 transition disabled:cursor-default',
                                        $e['activo'] => $clave === $auditoria->estado,
                                        'bg-white text-gray-400 ring-gray-200' => $clave !== $auditoria->estado && $i > $posicion,
                                        'bg-gray-50 text-gray-600 ring-gray-200' => $clave !== $auditoria->estado && $i < $posicion,
                                        'hover:ring-gray-300 hover:text-gray-700' => $clicable,
                                    ])>
                                    <i class="fas {{ $i < $posicion ? 'fa-check' : $cfg['icon'] }} text-[10px]"></i> {{ $cfg['label'] }}
                                </button>
                                @if (!$loop->last)<i class="fas fa-chevron-right px-0.5 text-[10px] text-gray-300"></i>@endif
                            </li>
                        @endforeach
                    </ol>

                    @can('update', $auditoria)
                        <form x-show="pendiente" x-cloak x-transition method="POST" action="{{ route('admin.auditorias.cambiarEstado', $auditoria) }}"
                            class="mt-3 flex items-center justify-between gap-3 rounded-xl border border-gray-200 bg-gray-50 px-3 py-2 text-sm">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="estado" :value="pendiente">
                            <span class="text-gray-700">¿Cambiar el estado a <b x-text="etiquetas[pendiente]"></b>?</span>
                            <span class="flex gap-2">
                                <button type="button" x-on:click="pendiente = null" class="rounded-lg px-3 py-1 text-xs text-gray-600 hover:bg-gray-200">Cancelar</button>
                                <button type="submit" class="rounded-lg bg-gray-900 px-3 py-1 text-xs font-medium text-white hover:bg-gray-800">Confirmar</button>
                            </span>
                        </form>
                    @endcan
                </div>
            </div>
        </div>

        @livewire('create-auditoria-proceso', ['auditoria' => $auditoria])
    </div>
</x-admin-layout>
