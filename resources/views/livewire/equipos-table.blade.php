@php
    $hayFiltros = $search !== '' || $filtroCiudad !== '' || $filtroEstado !== '' || $filtroMarca !== '';
    $total = $this->metricas['total'];

    $tarjetas = [
        '' => ['Total equipos', $total, 'fa-boxes', 'text-gray-700 bg-gray-100', 'bg-gray-500', 'ring-gray-400'],
        'libre' => ['Libres', $this->metricas['libre'], 'fa-check-circle', 'text-green-700 bg-green-100', 'bg-green-500', 'ring-green-500'],
        'asignado' => ['Asignados', $this->metricas['asignado'], 'fa-user-check', 'text-blue-700 bg-blue-100', 'bg-blue-500', 'ring-blue-500'],
        'defecto' => ['Con defecto', $this->metricas['defecto'], 'fa-tools', 'text-red-700 bg-red-100', 'bg-red-500', 'ring-red-500'],
    ];

    $totalCiudades = array_sum(array_column($this->porCiudad, 'total'));

    $chips = array_filter([
        'search' => $search !== '' ? 'Búsqueda: "' . $search . '"' : null,
        'filtroCiudad' => $filtroCiudad !== '' ? 'Ciudad: ' . ($ciudades[$filtroCiudad] ?? '-') : null,
        'filtroEstado' => $filtroEstado !== '' ? 'Estado: ' . ($estados[$filtroEstado] ?? '-') : null,
        'filtroMarca' => $filtroMarca !== '' ? 'Marca: ' . $filtroMarca : null,
    ]);

    $columnas = ['nombre' => 'Equipo', 'marca' => 'Marca', 'modelo' => 'Modelo', 'serie' => 'Serie'];
@endphp

<div class="px-4 sm:px-6 py-4 space-y-4">
    {{-- ===================== ENCABEZADO ===================== --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white">Stock de equipos</h2>
            <p class="text-sm text-gray-500">Haz clic en una tarjeta o ciudad para filtrar.</p>
        </div>

        <button type="button" wire:click="generarExcelEquipos" wire:loading.attr="disabled"
            wire:target="generarExcelEquipos"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-green-600 text-white text-sm font-medium shadow-sm hover:bg-green-700 disabled:opacity-60 disabled:cursor-wait">
            <i class="fas fa-file-excel" wire:loading.remove wire:target="generarExcelEquipos"></i>
            <i class="fas fa-spinner fa-spin" wire:loading wire:target="generarExcelEquipos"></i>
            <span wire:loading.remove wire:target="generarExcelEquipos">Exportar Excel</span>
            <span wire:loading wire:target="generarExcelEquipos">Generando...</span>
        </button>
    </div>

    {{-- ===================== MÉTRICAS ===================== --}}
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        @foreach ($tarjetas as $clave => [$titulo, $valor, $icono, $colorIcono, $colorBarra, $anillo])
            @php
                $porcentaje = $total > 0 ? round(($valor / $total) * 100) : 0;
                $activa = $clave !== '' && $filtroEstado === $clave;
            @endphp
            <button type="button" wire:key="metrica-{{ $clave ?: 'total' }}"
                wire:click="filtrarEstado('{{ $clave }}')" aria-pressed="{{ $activa ? 'true' : 'false' }}"
                class="text-left rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 p-4 shadow-sm hover:shadow-md transition {{ $activa ? 'ring-2 ' . $anillo : '' }}">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $titulo }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900 dark:text-white">{{ number_format($valor) }}</p>
                    </div>
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-lg {{ $colorIcono }}">
                        <i class="fas {{ $icono }}"></i>
                    </span>
                </div>
                @if ($clave !== '')
                    <div class="mt-3 h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                        <div class="h-full {{ $colorBarra }}" style="width: {{ $porcentaje }}%"></div>
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ $porcentaje }}% del total</p>
                @else
                    <p class="mt-3 text-xs text-gray-500">Ver todos los estados</p>
                @endif
            </button>
        @endforeach
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @foreach ($this->porCiudad as $id => $ciudad)
            @php $pct = $totalCiudades > 0 ? round(($ciudad['total'] / $totalCiudades) * 100) : 0; @endphp
            <button type="button" wire:key="ciudad-{{ $id }}" wire:click="filtrarCiudad('{{ $id }}')"
                aria-pressed="{{ $filtroCiudad === (string) $id ? 'true' : 'false' }}"
                class="rounded-xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 px-4 py-3 text-left shadow-sm hover:shadow-md {{ $filtroCiudad === (string) $id ? 'ring-2 ring-indigo-500' : '' }}">
                <div class="flex items-center justify-between text-sm">
                    <span class="font-medium text-gray-700 dark:text-gray-200">
                        <i class="fas fa-map-marker-alt text-indigo-500 mr-1"></i> {{ $ciudad['nombre'] }}
                    </span>
                    <span class="text-gray-500">{{ number_format($ciudad['total']) }} · {{ $pct }}%</span>
                </div>
                <div class="mt-2 h-1.5 rounded-full bg-gray-100 dark:bg-gray-700 overflow-hidden">
                    <div class="h-full bg-indigo-500" style="width: {{ $pct }}%"></div>
                </div>
            </button>
        @endforeach
    </div>

    {{-- ===================== FILTROS ===================== --}}
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
        <div class="relative sm:col-span-2">
            <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400 text-sm"></i>
            <input type="search" wire:model.live.debounce.400ms="search" aria-label="Buscar equipos"
                class="w-full pl-9 text-sm form-input rounded-lg border-gray-300 shadow-sm"
                placeholder="Buscar por usuario, cuadrilla, equipo, marca, modelo o serie">
        </div>

        <select wire:model.live="filtroCiudad" aria-label="Ciudad" class="text-sm form-select rounded-lg border-gray-300 shadow-sm">
            <option value="">Todas las ciudades</option>
            @foreach ($ciudades as $id => $nombre)
                <option value="{{ $id }}">{{ $nombre }}</option>
            @endforeach
        </select>

        <select wire:model.live="filtroEstado" aria-label="Estado" class="text-sm form-select rounded-lg border-gray-300 shadow-sm">
            <option value="">Todos los estados</option>
            @foreach ($estados as $valor => $nombre)
                <option value="{{ $valor }}">{{ $nombre }}</option>
            @endforeach
        </select>

        <select wire:model.live="filtroMarca" aria-label="Marca" class="text-sm form-select rounded-lg border-gray-300 shadow-sm">
            <option value="">Todas las marcas</option>
            @foreach ($this->marcas as $marca)
                <option value="{{ $marca }}">{{ $marca }}</option>
            @endforeach
        </select>
    </div>

    @if ($hayFiltros)
        <div class="flex flex-wrap items-center gap-2">
            @foreach ($chips as $filtro => $texto)
                <button type="button" wire:key="chip-{{ $filtro }}" wire:click="quitarFiltro('{{ $filtro }}')"
                    class="inline-flex items-center gap-2 text-xs bg-indigo-50 text-indigo-700 px-2.5 py-1 rounded-full hover:bg-indigo-100">
                    {{ $texto }} <i class="fas fa-times"></i>
                </button>
            @endforeach
            <button type="button" wire:click="limpiarFiltros" class="text-xs font-medium text-gray-500 hover:text-red-600">
                Limpiar todo
            </button>
        </div>
    @endif

    {{-- ===================== TABLA ===================== --}}
    <div class="relative rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <div wire:loading.delay
            wire:target="search,filtroCiudad,filtroEstado,filtroMarca,sortBy,perPage,filtrarEstado,filtrarCiudad,quitarFiltro,limpiarFiltros,gotoPage,nextPage,previousPage"
            class="absolute inset-x-0 top-0 z-10 h-1 bg-indigo-500 animate-pulse"></div>

        <div class="overflow-x-auto max-h-[70vh]"
            wire:loading.class="opacity-60"
            wire:target="search,filtroCiudad,filtroEstado,filtroMarca,sortBy,perPage,filtrarEstado,filtrarCiudad,quitarFiltro,limpiarFiltros,gotoPage,nextPage,previousPage">
            <table class="w-full text-sm text-left text-gray-600 dark:text-gray-400">
                <thead class="sticky top-0 text-xs uppercase text-gray-700 bg-gray-50 dark:bg-gray-700 dark:text-gray-300">
                    <tr>
                        @foreach ($columnas as $campo => $etiqueta)
                            <th scope="col" class="px-4 py-3"
                                aria-sort="{{ $sortField === $campo ? ($sortDirection === 'asc' ? 'ascending' : 'descending') : 'none' }}">
                                <button type="button" wire:click="sortBy('{{ $campo }}')"
                                    class="inline-flex items-center gap-1 uppercase font-semibold hover:text-indigo-600">
                                    {{ $etiqueta }}
                                    <i class="fas {{ $sortField === $campo ? ($sortDirection === 'asc' ? 'fa-sort-up text-indigo-500' : 'fa-sort-down text-indigo-500') : 'fa-sort text-gray-300' }}"></i>
                                </button>
                            </th>
                        @endforeach
                        <th scope="col" class="px-4 py-3">Asignación</th>
                        <th scope="col" class="px-4 py-3">Ciudad</th>
                        <th scope="col" class="px-4 py-3">Observaciones</th>
                        <th scope="col" class="px-4 py-3">Activo</th>
                        <th scope="col" class="px-4 py-3 text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700 bg-white dark:bg-gray-800">
                    @forelse ($equipos as $equipo)
                        @php
                            $usuario = $equipo->users->first();
                            $cuadrilla = $equipo->cuadrillaActiva->first();
                            $asignado = $usuario || $cuadrilla;
                            $activo = (int) $equipo->estado === 1;
                        @endphp
                        <tr wire:key="equipo-{{ $equipo->id }}" class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                            <td class="px-4 py-3 font-medium text-gray-900 dark:text-white">{{ $equipo->nombre }}</td>
                            <td class="px-4 py-3">{{ $equipo->marca ?: '-' }}</td>
                            <td class="px-4 py-3">{{ $equipo->modelo ?: '-' }}</td>
                            <td class="px-4 py-3 font-mono text-xs">{{ $equipo->serie ?: '-' }}</td>
                            <td class="px-4 py-3">
                                @if ((int) $equipo->estado === 0)
                                    <span class="inline-block text-xs font-medium px-2.5 py-0.5 rounded-full bg-red-100 text-red-800">Con defecto</span>
                                @endif
                                @if ($usuario)
                                    <span class="inline-block text-xs font-medium px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800">
                                        <i class="fas fa-user mr-1"></i>{{ $usuario->name }}
                                    </span>
                                @elseif ($cuadrilla)
                                    <span class="inline-block text-xs font-medium px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-800">
                                        <i class="fas fa-users mr-1"></i>{{ $cuadrilla->cua_nombre }}
                                    </span>
                                @elseif ($activo)
                                    <span class="inline-block text-xs font-medium px-2.5 py-0.5 rounded-full bg-green-100 text-green-800">Libre</span>
                                @elseif ((int) $equipo->estado !== 0)
                                    <span class="inline-block text-xs font-medium px-2.5 py-0.5 rounded-full bg-yellow-100 text-yellow-800">Desconocido</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">{{ $ciudades[(int) $equipo->ciudad] ?? '-' }}</td>
                            <td class="px-4 py-3 max-w-[220px] truncate" title="{{ $equipo->observacion }}">
                                {{ $equipo->observacion ?: '-' }}
                            </td>
                            <td class="px-4 py-3">
                                <button type="button" role="switch" aria-checked="{{ $activo ? 'true' : 'false' }}"
                                    aria-label="Activar o desactivar {{ $equipo->nombre }}"
                                    wire:click="cambiarEstado({{ $equipo->id }})" wire:loading.attr="disabled"
                                    wire:target="cambiarEstado({{ $equipo->id }})" @disabled($asignado)
                                    title="{{ $asignado ? 'Libera la asignación para cambiar el estado' : ($activo ? 'Desactivar' : 'Activar') }}"
                                    class="relative inline-flex h-6 w-11 items-center rounded-full transition disabled:opacity-40 disabled:cursor-not-allowed {{ $activo ? 'bg-blue-600' : 'bg-gray-300' }}">
                                    <span class="inline-block h-5 w-5 rounded-full bg-white shadow transition {{ $activo ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                                </button>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('admin.equipos.edit', $equipo) }}" title="Editar"
                                        aria-label="Editar {{ $equipo->nombre }}"
                                        class="h-8 w-8 inline-flex items-center justify-center rounded-lg text-indigo-600 hover:bg-indigo-50">
                                        <i class="fas fa-pen"></i>
                                    </a>
                                    <a href="{{ route('admin.historial', $equipo) }}" title="Historial"
                                        aria-label="Historial de {{ $equipo->nombre }}"
                                        class="h-8 w-8 inline-flex items-center justify-center rounded-lg text-gray-600 hover:bg-gray-100">
                                        <i class="fas fa-history"></i>
                                    </a>
                                    <button type="button" @disabled($asignado)
                                        x-on:click="$dispatch('confirmar-eliminar', { id: {{ $equipo->id }}, nombre: @js($equipo->nombre) })"
                                        title="{{ $asignado ? 'No se puede eliminar un equipo asignado' : 'Eliminar' }}"
                                        aria-label="Eliminar {{ $equipo->nombre }}"
                                        class="h-8 w-8 inline-flex items-center justify-center rounded-lg text-red-600 hover:bg-red-50 disabled:opacity-30 disabled:cursor-not-allowed">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-gray-500">
                                <i class="fas fa-box-open text-3xl mb-2 block"></i>
                                No se encontraron equipos.
                                @if ($hayFiltros)
                                    <button type="button" wire:click="limpiarFiltros" class="block mx-auto mt-2 text-indigo-600 hover:underline">
                                        Limpiar filtros
                                    </button>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- ===================== PAGINACIÓN ===================== --}}
    <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
        <label class="flex items-center gap-2 text-sm text-gray-600">
            Mostrar
            <select wire:model.live.number="perPage" class="text-sm form-select rounded-md border-gray-300">
                @foreach ($opcionesPorPagina as $opcion)
                    <option value="{{ $opcion }}">{{ $opcion }}</option>
                @endforeach
            </select>
            registros
        </label>
        <div class="w-full sm:w-auto">{{ $equipos->links() }}</div>
    </div>

    {{-- ===================== MODAL ===================== --}}
    <x-dialog-modal wire:model="openModal">
        <x-slot name="title">Motivo de desactivación</x-slot>

        <x-slot name="content">
            <div x-data>
                <textarea wire:model="observacion" rows="4" maxlength="255"
                    class="w-full p-2 border border-gray-300 rounded-md shadow-sm focus:ring focus:border-blue-300"
                    placeholder="Describe por qué desactivas este equipo (mínimo 5 caracteres)"></textarea>
                <p class="text-xs text-gray-400 text-right" x-text="($wire.observacion || '').length + ' / 255'"></p>
            </div>
            @error('observacion')
                <span class="text-red-500 text-sm">{{ $message }}</span>
            @enderror
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button wire:click="cerrarModal" class="mr-2">Cancelar</x-secondary-button>
            <x-danger-button wire:click="confirmarDesactivacion" wire:loading.attr="disabled"
                wire:target="confirmarDesactivacion">
                Guardar motivo
            </x-danger-button>
        </x-slot>
    </x-dialog-modal>
</div>

@assets
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endassets

@script
    <script>
        $wire.on('swal', ({ icon, title, text }) => {
            const toast = icon === 'success';
            Swal.fire({
                icon, title, text,
                toast,
                position: toast ? 'top-end' : 'center',
                timer: toast ? 3000 : undefined,
                showConfirmButton: !toast,
            });
        });

        $wire.$el.addEventListener('confirmar-eliminar', ({ detail }) => {
            Swal.fire({
                title: '¿Eliminar equipo?',
                text: `Se eliminará "${detail.nombre}". No podrás revertirlo.`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
            }).then(({ isConfirmed }) => {
                if (isConfirmed) $wire.delete(detail.id);
            });
        });
    </script>
@endscript