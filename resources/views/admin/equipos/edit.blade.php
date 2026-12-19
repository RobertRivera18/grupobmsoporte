<x-admin-layout :breadcrumbs="[
    [
        'name' => 'Home',
        'url' => route('admin.dashboard'),
    ],
    [
        'name' => 'Equipos',
        'url' => route('admin.equipos.index'),
    ],
    [
        'name' => 'Editar',
    ],
]">
    <x-slot name="action">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.historial', $equipo) }}"
                class="inline-flex items-center gap-2 text-indigo-700 bg-indigo-50 border border-indigo-200 hover:bg-indigo-100 focus:outline-none focus:ring-4 focus:ring-indigo-200 font-medium rounded-lg text-sm px-5 py-2.5 mb-2">
                <i class="fas fa-clock-rotate-left"></i>
                Historial
            </a>
            <a href="{{ route('admin.equipos.index') }}"
                class="inline-flex items-center gap-2 text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-200 font-medium rounded-lg text-sm px-5 py-2.5 me-2 mb-2">
                <i class="fas fa-arrow-left"></i>
                Volver al listado
            </a>
        </div>
    </x-slot>

    @php
        $defecto = (int) $equipo->estado === 0;
        $asignadoA = $equipo->users->first()?->name;
        $cuadrilla = $equipo->cuadrillaActiva->first()?->cua_nombre;
    @endphp

    <form action="{{ route('admin.equipos.update', $equipo) }}" method="POST" novalidate
        x-data="{
            enviando: false,
            cambios: @js($errors->any()),
            mac: @js(old('mac', $equipo->mac ?? '')),
            get macLimpia() { return this.mac.replace(/[^0-9a-fA-F]/g, '') },
            get macValida() { return this.macLimpia.length === 12 },
            formatearMac() {
                const hex = this.macLimpia.toUpperCase().slice(0, 12);
                this.mac = hex.match(/.{1,2}/g)?.join(':') ?? '';
            },
        }"
        @input="cambios = true" @change="cambios = true" @submit="enviando = true"
        @beforeunload.window="if (cambios && !enviando) { $event.preventDefault(); $event.returnValue = ''; }"
        class="max-w-4xl mx-auto space-y-6">
        @csrf
        @method('PUT')

        {{-- Encabezado con resumen del equipo --}}
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-6">
            <div class="flex flex-col sm:flex-row sm:items-start gap-4">
                <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 shrink-0">
                    <i class="fas fa-pen-to-square text-xl"></i>
                </div>

                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-semibold text-gray-800 truncate">{{ $equipo->nombre }}</h1>
                        @if ($defecto)
                            <span class="inline-flex items-center gap-1 rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-700">
                                <i class="fas fa-triangle-exclamation"></i> Con defecto
                            </span>
                        @elseif ($asignadoA || $cuadrilla)
                            <span class="inline-flex items-center gap-1 rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-700">
                                <i class="fas fa-user-check"></i> Asignado
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-700">
                                <i class="fas fa-circle-check"></i> Libre
                            </span>
                        @endif
                    </div>

                    <p class="mt-1 text-sm text-gray-500 font-mono">{{ $equipo->marca }} · {{ $equipo->modelo }} · {{ $equipo->serie }}</p>

                    <dl class="mt-3 grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <dt class="text-gray-400">Asignado a</dt>
                            <dd class="font-medium text-gray-700">
                                {{ $asignadoA ?? ($cuadrilla ? 'Cuadrilla ' . $cuadrilla : 'Nadie') }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Registrado</dt>
                            <dd class="font-medium text-gray-700">{{ $equipo->created_at?->format('d/m/Y') ?? '—' }}</dd>
                        </div>
                        <div>
                            <dt class="text-gray-400">Última modificación</dt>
                            <dd class="font-medium text-gray-700" title="{{ $equipo->updated_at?->format('d/m/Y H:i') }}">
                                {{ $equipo->updated_at?->diffForHumans() ?? '—' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            @if ($defecto && $equipo->observacion)
                <div class="mt-4 flex items-start gap-2 rounded-lg bg-red-50 border border-red-100 p-3 text-sm text-red-700">
                    <i class="fas fa-comment-dots mt-0.5"></i>
                    <p><span class="font-semibold">Motivo del defecto:</span> {{ $equipo->observacion }}</p>
                </div>
            @endif
        </div>

        @include('admin.equipos.partials.form', ['equipo' => $equipo])

        {{-- Acciones --}}
        <div class="sticky bottom-0 -mx-2 px-2 py-3 bg-gray-50/90 backdrop-blur border-t border-gray-200 sm:static sm:mx-0 sm:px-0 sm:bg-transparent sm:border-0 sm:backdrop-blur-none">
            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
                <p class="text-xs text-amber-600 sm:mr-auto" x-show="cambios && !enviando" x-cloak>
                    <i class="fas fa-circle text-[6px] align-middle mr-1"></i>
                    Tienes cambios sin guardar
                </p>
                <a href="{{ route('admin.equipos.index') }}"
                    class="inline-flex justify-center items-center px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-200">
                    Cancelar
                </a>
                <button type="submit" :disabled="enviando"
                    class="inline-flex justify-center items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-300 disabled:opacity-60 disabled:cursor-not-allowed">
                    <i class="fas" :class="enviando ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                    <span x-text="enviando ? 'Guardando…' : 'Guardar cambios'">Guardar cambios</span>
                </button>
            </div>
        </div>
    </form>
</x-admin-layout>
