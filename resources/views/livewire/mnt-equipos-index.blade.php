<div class="p-4 sm:p-6 lg:p-8 bg-slate-50 min-h-screen">
    <div class="max-w-7xl mx-auto space-y-6">

        <!-- Encabezado de la Sección -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-slate-800 tracking-tight">Mantenimiento de Equipos</h1>
                <p class="text-xs sm:text-sm text-slate-500 mt-1">Control directo y simple de intervenciones de TI.</p>
            </div>
            <button wire:click="create"
                class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-medium text-sm rounded-xl shadow-sm hover:shadow transition-all duration-200">
                <i class="fa-solid fa-plus text-xs"></i>
                <span>Nuevo Mantenimiento</span>
            </button>
        </div>

        <!-- Mensaje de Alerta -->
        @if (session()->has('message'))
            <div
                class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-xl text-sm flex items-center justify-between shadow-sm">
                <div class="flex items-center gap-2">
                    <i class="fa-solid fa-circle-check text-emerald-500 text-base"></i>
                    <span>{{ session('message') }}</span>
                </div>
            </div>
        @endif

        <!-- Filtros y Búsqueda -->
        <div
            class="bg-white p-4 rounded-xl shadow-sm border border-slate-200/80 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div class="relative sm:col-span-1 lg:col-span-2">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                </div>
                <input type="text" wire:model.live="search" placeholder="Buscar por equipo o código..."
                    class="w-full pl-9 pr-4 py-2 text-sm border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 placeholder-slate-400 transition-colors">
            </div>
            <div>
                <select wire:model.live="tipoFiltro"
                    class="w-full py-2 px-3 text-sm border-slate-200 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 text-slate-700 transition-colors">
                    <option value="">Todos los tipos</option>
                    <option value="preventivo">Preventivo</option>
                    <option value="correctivo">Correctivo</option>
                </select>
            </div>
        </div>

        <!-- VISTA MÓVIL Y TABLET: Cards (se muestra solo en < md) -->
        <div class="grid grid-cols-1 gap-4 md:hidden">
            @forelse($mantenimientos as $item)
                <div class="bg-white rounded-xl border border-slate-200/80 p-4 shadow-sm space-y-3">
                    <!-- Cabecera Card -->
                    <div class="flex items-start justify-between gap-2 border-b border-slate-100 pb-3">
                        <div>
                            <h3 class="font-semibold text-slate-900 text-base">
                                {{ $item->equipo->nombre ?? 'Sin Equipo' }}</h3>
                            <span class="text-xs font-mono text-slate-400">{{ $item->equipo->serie ?? 'S/C' }}</span>
                        </div>
                        <!-- Badge Prioridad -->
                        <span
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium
                            @if (in_array($item->prioridad, ['alta', 'critica'])) bg-rose-50 text-rose-700 border border-rose-200/60
                            @elseif($item->prioridad === 'media') bg-amber-50 text-amber-700 border border-amber-200/60
                            @else bg-slate-100 text-slate-700 border border-slate-200/60 @endif">
                            <span
                                class="w-1.5 h-1.5 rounded-full 
                                @if (in_array($item->prioridad, ['alta', 'critica'])) bg-rose-500 
                                @elseif($item->prioridad === 'media') bg-amber-500 
                                @else bg-slate-400 @endif"></span>
                            {{ ucfirst($item->prioridad) }}
                        </span>
                    </div>

                    <!-- Datos Generales -->
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <span class="text-slate-400 block">Tipo</span>
                            <span class="font-medium text-slate-700 capitalize">{{ $item->tipo_mantenimiento }}</span>
                        </div>
                        <div>
                            <span class="text-slate-400 block">Fecha</span>
                            <span class="font-mono text-slate-600">{{ $item->created_at->format('d/m/Y H:i') }}</span>
                        </div>
                    </div>

                    <!-- Servicios Realizados (Solo Lectura) -->
                    <div class="bg-slate-50 p-3 rounded-lg border border-slate-100 space-y-1.5">
                        <span class="text-xs font-medium text-slate-500 block mb-1">Servicios realizados:</span>
                        @forelse ($item->detalles as $det)
                            <div class="flex items-center gap-2 text-xs text-slate-700 font-medium">
                                <i class="fa-solid fa-check text-indigo-500 text-[10px]"></i>
                                <span>{{ $det->servicio->nombre ?? 'Servicio' }}</span>
                            </div>
                        @empty
                            <span class="text-xs text-slate-400 italic">Sin servicios vinculados.</span>
                        @endforelse
                    </div>

                    <!-- Botones de Acción -->
                    <div class="flex items-center justify-end gap-1 pt-2 border-t border-slate-100">
                        <button wire:click="show({{ $item->id }})" title="Ver detalles"
                            class="px-3 py-1.5 text-sky-600 hover:bg-sky-50 rounded-lg text-xs font-medium transition-colors inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-eye"></i>
                            <span>Ver</span>
                        </button>
                        <button wire:click="edit({{ $item->id }})" title="Editar"
                            class="px-3 py-1.5 text-indigo-600 hover:bg-indigo-50 rounded-lg text-xs font-medium transition-colors inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-pen-to-square"></i>
                            <span>Editar</span>
                        </button>
                        <button wire:click="delete({{ $item->id }})" wire:confirm="¿Eliminar este registro?"
                            title="Eliminar"
                            class="px-3 py-1.5 text-rose-600 hover:bg-rose-50 rounded-lg text-xs font-medium transition-colors inline-flex items-center gap-1.5">
                            <i class="fa-solid fa-trash-can"></i>
                            <span>Eliminar</span>
                        </button>
                    </div>
                </div>
            @empty
                <div class="bg-white rounded-xl p-8 text-center border border-slate-200/80">
                    <p class="text-slate-400 text-sm">Sin registros encontrados.</p>
                </div>
            @endforelse
        </div>

        <!-- VISTA ESCRITORIO: Tabla -->
        <div class="hidden md:block bg-white rounded-xl shadow-sm border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm text-slate-600">
                    <thead class="bg-slate-50/80 text-xs font-semibold text-slate-500 uppercase tracking-wider">
                        <tr>
                            <th class="px-6 py-3.5">Fecha</th>
                            <th class="px-6 py-3.5">Equipo</th>
                            <th class="px-6 py-3.5">Tipo</th>
                            <th class="px-6 py-3.5">Prioridad</th>
                            <th class="px-6 py-3.5">Servicios Realizados</th>
                            <th class="px-6 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200">
                        @forelse($mantenimientos as $item)
                            <tr class="hover:bg-slate-50/60 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap text-xs font-mono text-slate-500">
                                    {{ $item->created_at->format('d/m/Y H:i') }}
                                </td>
                                <td class="px-6 py-4">
                                    <span
                                        class="font-medium text-slate-900 block">{{ $item->equipo->nombre ?? 'N/A' }}</span>
                                    <span
                                        class="text-xs text-slate-400 font-mono">{{ $item->equipo->serie ?? '' }}</span>
                                    <span
                                        class="text-xs text-slate-400 font-mono">{{ $item->equipo->marca ?? '' }}</span>
                                </td>

                                <td class="px-6 py-4 capitalize text-slate-700">{{ $item->tipo_mantenimiento }}</td>
                                <td class="px-6 py-4">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium
                                        @if (in_array($item->prioridad, ['alta', 'critica'])) bg-rose-50 text-rose-700 border border-rose-200/60
                                        @elseif($item->prioridad === 'media') bg-amber-50 text-amber-700 border border-amber-200/60
                                        @else bg-slate-100 text-slate-700 border border-slate-200/60 @endif">
                                        <span
                                            class="w-1.5 h-1.5 rounded-full 
                                            @if (in_array($item->prioridad, ['alta', 'critica'])) bg-rose-500 
                                            @elseif($item->prioridad === 'media') bg-amber-500 
                                            @else bg-slate-400 @endif"></span>
                                        {{ ucfirst($item->prioridad) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="space-y-1">
                                        @forelse ($item->detalles as $det)
                                            <div class="flex items-center gap-1.5 text-xs text-slate-700">
                                                <i class="fa-solid fa-check text-indigo-500 text-[10px]"></i>
                                                <span>{{ $det->servicio->nombre ?? 'Servicio' }}</span>
                                            </div>
                                        @empty
                                            <span class="text-xs text-slate-400 italic">Sin servicios</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1">
                                        <button wire:click="show({{ $item->id }})" title="Ver detalles"
                                            class="p-2 text-sky-600 hover:text-sky-900 hover:bg-sky-50 rounded-lg transition-colors">
                                            <i class="fa-solid fa-eye text-sm"></i>
                                        </button>
                                        <button wire:click="edit({{ $item->id }})" title="Editar mantenimiento"
                                            class="p-2 text-indigo-600 hover:text-indigo-900 hover:bg-indigo-50 rounded-lg transition-colors">
                                            <i class="fa-solid fa-pen-to-square text-sm"></i>
                                        </button>
                                        <button wire:click="delete({{ $item->id }})"
                                            wire:confirm="¿Eliminar este registro?" title="Eliminar mantenimiento"
                                            class="p-2 text-rose-600 hover:text-rose-900 hover:bg-rose-50 rounded-lg transition-colors">
                                            <i class="fa-solid fa-trash-can text-sm"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-slate-400">Sin registros
                                    disponibles.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="px-6 py-4 border-t border-slate-200/80 bg-slate-50/50">
                {{ $mantenimientos->links() }}
            </div>
        </div>

        <!-- MODAL -->
        @if ($modalOpen)
            <div
                class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/60 backdrop-blur-sm transition-opacity">
                <div
                    class="bg-white rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col max-h-[90vh]">

                    <!-- Header Modal -->
                    <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                        <h3 class="font-bold text-slate-800 text-base sm:text-lg">
                            {{ $isEdit ? 'Editar Mantenimiento' : 'Nuevo Mantenimiento' }}
                        </h3>
                        <button wire:click="closeModal"
                            class="p-1 rounded-lg text-slate-400 hover:text-slate-600 hover:bg-slate-100 transition-colors">
                            <i class="fa-solid fa-xmark text-lg"></i>
                        </button>
                    </div>

                    <!-- Form Modal (Scrollable) -->
                    <form wire:submit.prevent="{{ $isEdit ? 'update' : 'store' }}"
                        class="p-6 space-y-4 overflow-y-auto flex-1">
                        <div>
                            @livewire('equipo-selector', ['equipoId' => $equipo_id], key('equipo-selector-' . $mantenimiento_id))
                            @error('equipo_id')
                                <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Tipo</label>
                                <select wire:model="tipo_mantenimiento"
                                    class="w-full text-sm border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                    <option value="preventivo">Preventivo</option>
                                    <option value="correctivo">Correctivo</option>
                                </select>
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Prioridad</label>
                                <select wire:model="prioridad"
                                    class="w-full text-sm border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                    <option value="baja">Baja</option>
                                    <option value="media">Media</option>
                                    <option value="alta">Alta</option>
                                    <option value="critica">Crítica</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-2">Servicios
                                / Tareas a realizar</label>
                            <div
                                class="max-h-44 overflow-y-auto border border-slate-200 rounded-lg p-3 space-y-2 bg-slate-50/50">
                                @foreach ($servicios as $srv)
                                    <label
                                        class="flex items-center gap-2.5 text-sm text-slate-700 cursor-pointer hover:bg-white p-1 rounded transition-colors">
                                        <input type="checkbox" value="{{ $srv->id }}"
                                            wire:model="servicios_seleccionados"
                                            class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                                        <span class="text-xs sm:text-sm">{{ $srv->nombre }} <span
                                                class="text-xs text-slate-400">({{ $srv->area }})</span></span>
                                    </label>
                                @endforeach
                            </div>
                            @error('servicios_seleccionados')
                                <span class="text-rose-500 text-xs mt-1 block">{{ $message }}</span>
                            @enderror
                        </div>

                        <div>
                            <label
                                class="block text-xs font-semibold text-slate-700 uppercase tracking-wider mb-1">Observaciones</label>
                            <textarea wire:model="observaciones" rows="3"
                                class="w-full text-sm border-slate-300 rounded-lg focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 placeholder-slate-400"
                                placeholder="Notas adicionales..."></textarea>
                        </div>
                        <!-- Subida de Imágenes Dropzone -->
                        <div class="space-y-2" x-data="{ isDropping: false }" x-on:dragover.prevent="isDropping = true"
                            x-on:dragleave.prevent="isDropping = false"
                            x-on:drop.prevent="isDropping = false; $refs.fileInput.files = $event.dataTransfer.files; $refs.fileInput.dispatchEvent(new Event('change'))">

                            <label class="block text-xs font-semibold text-slate-700 uppercase tracking-wider">
                                Evidencias / Fotos del Mantenimiento
                            </label>

                            <!-- Área Dropzone -->
                            <div :class="isDropping ? 'border-indigo-500 bg-indigo-50/50' : 'border-slate-300 bg-slate-50/50'"
                                class="relative border-2 border-dashed rounded-xl p-4 text-center hover:bg-slate-100/60 transition-colors cursor-pointer group">

                                <input type="file" wire:model="imagenes_nuevas" multiple accept="image/*"
                                    x-ref="fileInput"
                                    class="absolute inset-0 w-full h-full opacity-0 cursor-pointer z-10">

                                <div class="space-y-1">
                                    <i
                                        class="fa-solid fa-cloud-arrow-up text-2xl text-slate-400 group-hover:text-indigo-600 transition-colors"></i>
                                    <div class="text-xs text-slate-600">
                                        <span class="font-medium text-indigo-600">Haz clic para subir</span> o arrastra
                                        y suelta aquí
                                    </div>
                                    <p class="text-[10px] text-slate-400">PNG, JPG, WEBP hasta 10MB por imagen</p>
                                </div>

                                <!-- Indicador de carga -->
                                <div wire:loading wire:target="imagenes_nuevas"
                                    class="absolute inset-0 bg-white/80 backdrop-blur-sm flex items-center justify-center rounded-xl z-20">
                                    <div class="flex items-center gap-2 text-xs font-medium text-indigo-600">
                                        <i class="fa-solid fa-spinner animate-spin"></i>
                                        <span>Cargando imágenes...</span>
                                    </div>
                                </div>
                            </div>

                            @error('imagenes_nuevas.*')
                                <span class="text-rose-500 text-xs block">{{ $message }}</span>
                            @enderror

                            <!-- Previsualización de imágenes seleccionadas (Aún no guardadas) -->
                            @if (!empty($imagenes_nuevas))
                                <div class="mt-3">
                                    <span class="text-[11px] font-medium text-slate-500 block mb-1.5">Fotos
                                        seleccionadas:</span>
                                    <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                                        @foreach ($imagenes_nuevas as $index => $img)
                                            <div
                                                class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-square bg-slate-100">
                                                <img src="{{ $img->temporaryUrl() }}"
                                                    class="w-full h-full object-cover">
                                                <button type="button"
                                                    wire:click="removeTempImage({{ $index }})"
                                                    class="absolute top-1 right-1 bg-rose-600 text-white rounded-full p-1 text-[10px] leading-none opacity-90 hover:opacity-100 shadow-sm transition-opacity">
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endif

                            @if ($isEdit && isset($mantenimiento_id))
                                @php
                                    $imagenesExistentes = \App\Models\MantenimientoImagen::where(
                                        'mantenimiento_id',
                                        $mantenimiento_id,
                                    )->get();
                                @endphp
                                @if ($imagenesExistentes->count() > 0)
                                    <div class="mt-3">
                                        <span class="text-[11px] font-medium text-slate-500 block mb-1.5">Fotos
                                            adjuntas al mantenimiento:</span>
                                        <div class="grid grid-cols-4 sm:grid-cols-5 gap-2">
                                            @foreach ($imagenesExistentes as $imgBD)
                                                <div
                                                    class="relative group rounded-lg overflow-hidden border border-slate-200 aspect-square bg-slate-100">
                                                    <img src="{{ asset('storage/' . $imgBD->ruta) }}"
                                                        class="w-full h-full object-cover">
                                                    <button type="button"
                                                        wire:click="deleteImagenBD({{ $imgBD->id }})"
                                                        wire:confirm="¿Eliminar esta imagen?"
                                                        class="absolute top-1 right-1 bg-rose-600 text-white rounded-full p-1 text-[10px] leading-none opacity-90 hover:opacity-100 shadow-sm transition-opacity">
                                                        <i class="fa-solid fa-trash-can"></i>
                                                    </button>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            @endif
                        </div>
                        <div class="pt-4 flex items-center justify-end gap-3 border-t border-slate-100">
                            <button type="button" wire:click="closeModal"
                                class="px-4 py-2 border border-slate-300 text-slate-600 hover:bg-slate-50 text-sm font-medium rounded-lg transition-colors">
                                Cancelar
                            </button>
                            <button type="submit"
                                class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-lg hover:bg-indigo-700 shadow-sm transition-colors">
                                {{ $isEdit ? 'Guardar Cambios' : 'Registrar' }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

    </div>
</div>
