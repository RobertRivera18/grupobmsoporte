<div>
    <div class="max-w-9xl mx-auto px-2 sm:px-4 lg:px-8 py-4 sm:py-8">

        {{-- Búsqueda --}}
        <div class="px-2 sm:px-6 py-3 flex items-center gap-3">
            <input wire:model.live.debounce.400ms="search"
                class="text-sm form-input flex-1 shadow-sm rounded-full"
                placeholder="Buscar cuadrilla, colaborador o serie...">
            <i wire:loading.delay class="fas fa-spinner fa-spin text-indigo-600"></i>
        </div>

        {{-- Un solo listado: tarjetas en móvil, filas en escritorio --}}
        <div class="hidden lg:grid grid-cols-4 gap-4 px-4 py-3 bg-gray-50 text-xs font-medium text-gray-500 uppercase">
            <span>Nombre Cuadrilla</span>
            <span>Integrantes</span>
            <span>Equipos</span>
            <span>Opciones</span>
        </div>

        <div class="space-y-3 lg:space-y-0 lg:divide-y lg:divide-gray-200 transition-opacity"
            wire:loading.class.delay="opacity-60" wire:target="search, gotoPage, nextPage, previousPage">
            @forelse ($cuadrillas as $cuadrilla)
                <div wire:key="cuadrilla-{{ $cuadrilla->id }}"
                    class="grid grid-cols-1 lg:grid-cols-4 gap-4 p-4 bg-white rounded-lg shadow lg:rounded-none lg:shadow-none">

                    <div>
                        <div class="text-sm font-semibold text-gray-900">{{ $cuadrilla->cua_nombre }}</div>
                        <div class="text-xs text-gray-500">
                            {{ [1 => 'Guayaquil', 2 => 'Quito'][$cuadrilla->cua_ciudad] ?? 'Sin ciudad' }}
                        </div>
                    </div>

                    <div class="flex flex-col gap-1">
                        <span class="lg:hidden text-xs font-semibold text-gray-500 uppercase">Integrantes</span>
                        @forelse ($cuadrilla->usersActivos as $user)
                            <div class="flex items-center justify-between lg:justify-start gap-2"
                                wire:key="col-{{ $cuadrilla->id }}-{{ $user->id }}">
                                <span class="text-xs text-gray-700">{{ $user->name }}</span>
                                @if ($esAdmin)
                                    <button type="button" class="text-red-500 text-xs p-1 disabled:opacity-40"
                                        wire:click="eliminarColaborador({{ $user->id }}, {{ $cuadrilla->id }})"
                                        wire:confirm="¿Estás seguro de quitar a este colaborador de la cuadrilla?"
                                        wire:loading.attr="disabled" title="Quitar colaborador">❌</button>
                                @endif
                            </div>
                        @empty
                            <span class="text-gray-400 text-xs">Sin integrantes</span>
                        @endforelse
                        @if ($esAdmin)
                            <button type="button" class="self-start text-indigo-600 text-xs hover:underline"
                                x-on:click="$wire.open = true; $wire.agregarColaborador({{ $cuadrilla->id }})">+ Agregar</button>
                        @endif
                    </div>

                    <div class="flex flex-col gap-1">
                        <span class="lg:hidden text-xs font-semibold text-gray-500 uppercase">Equipos</span>
                        @forelse ($cuadrilla->equiposActivos as $equipo)
                            <div class="flex items-center justify-between lg:justify-start gap-2"
                                wire:key="eq-{{ $cuadrilla->id }}-{{ $equipo->id }}">
                                <span class="text-xs text-gray-700">{{ $equipo->nombre }} - {{ $equipo->marca }} - {{ $equipo->serie }}</span>
                                @if ($esAdmin)
                                    <button type="button" class="text-red-500 text-xs p-1 disabled:opacity-40"
                                        wire:click="eliminarEquipo({{ $cuadrilla->id }}, {{ $equipo->id }})"
                                        wire:confirm="¿Estás seguro de desasignar este equipo de la cuadrilla?"
                                        wire:loading.attr="disabled" title="Desasignar equipo">❌</button>
                                @endif
                            </div>
                        @empty
                            <span class="text-gray-400 text-xs">Sin equipos asignados</span>
                        @endforelse
                        @if ($esAdmin)
                            <button type="button" class="self-start text-indigo-600 text-xs hover:underline"
                                x-on:click="$wire.modalEquipos = true; $wire.agregarEquipo({{ $cuadrilla->id }})">+ Agregar</button>
                        @endif
                    </div>

                    @if ($esAdmin)
                        <div class="flex gap-5 items-start text-xl border-t pt-3 lg:border-0 lg:pt-0">
                            <button type="button" class="text-red-500" title="Subir comprobante"
                                x-on:click="$wire.upload = true; $wire.uploadFile({{ $cuadrilla->id }})">
                                <i class="fa fa-image"></i>
                            </button>
                            <button type="button" class="text-blue-500" title="Opciones"
                                x-on:click="$wire.opciones = true; $wire.abrirModalOpciones({{ $cuadrilla->id }})">
                                <i class="fas fa-list-alt"></i>
                            </button>
                            <button type="button" class="text-blue-500 disabled:opacity-40" title="Descargar comprobante"
                                wire:click="descargarArchivo({{ $cuadrilla->id }})" wire:loading.attr="disabled">
                                <i class="fa fa-download"></i>
                            </button>
                            @if ($cuadrilla->equiposActivos->isNotEmpty())
                                <button type="button" class="text-yellow-500 disabled:opacity-40" title="Generar acta de descargo"
                                    wire:click="actaDescargo({{ $cuadrilla->id }})" wire:loading.attr="disabled">
                                    <i class="fas fa-sticky-note"></i>
                                </button>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <div class="px-6 py-12 text-center bg-white rounded-lg shadow text-sm text-gray-500">
                    No se encontraron cuadrillas
                </div>
            @endforelse
        </div>

        <div class="mt-4 px-2 sm:px-6">{{ $cuadrillas->links() }}</div>
    </div>

    {{-- Modal colaboradores: solo consulta la BD cuando está abierto --}}
    <x-dialog-modal wire:model="open">
        <x-slot name="title">Colaboradores Disponibles</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="agregarColaborador" class="py-8 text-center text-gray-500">
                <i class="fas fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="agregarColaborador">
                @if ($open)
                    @php($disponibles = $this->colaboradoresDisponibles)
                    <input wire:model.live.debounce.400ms="searchColaboradores"
                        class="w-full text-sm border-gray-300 rounded-full px-4 py-2 mb-3"
                        placeholder="Buscar colaborador por nombre o cédula">
                    <div class="divide-y divide-gray-100">
                        @forelse ($disponibles as $colaborador)
                            <div class="flex justify-between items-center gap-3 py-2"
                                wire:key="disp-col-{{ $colaborador->id }}">
                                <div class="text-sm text-gray-700">
                                    {{ $colaborador->name }}
                                    <span class="block text-xs text-gray-500">{{ $colaborador->cedula }}</span>
                                </div>
                                <button type="button" wire:click="asignarColaborador({{ $colaborador->id }})"
                                    wire:loading.attr="disabled"
                                    class="text-xs px-3 py-1 bg-indigo-600 text-white rounded disabled:opacity-50">Asignar</button>
                            </div>
                        @empty
                            <p class="py-4 text-center text-sm text-gray-500">No hay colaboradores disponibles</p>
                        @endforelse
                    </div>
                    <div class="mt-3">{{ $disponibles->links(data: ['scrollTo' => false]) }}</div>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-danger-button x-on:click="$wire.open = false">Cerrar</x-danger-button>
        </x-slot>
    </x-dialog-modal>

    {{-- Modal equipos --}}
    <x-dialog-modal wire:model="modalEquipos">
        <x-slot name="title">Equipos Disponibles</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="agregarEquipo" class="py-8 text-center text-gray-500">
                <i class="fas fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="agregarEquipo">
                @if ($modalEquipos)
                    @php($libres = $this->equiposDisponibles)
                    <input wire:model.live.debounce.400ms="searchEquipos"
                        class="w-full text-sm border-gray-300 rounded-full px-4 py-2 mb-3"
                        placeholder="Buscar por nombre, serie, marca o modelo">
                    <div class="divide-y divide-gray-100">
                        @forelse ($libres as $equipo)
                            <div class="flex justify-between items-center gap-3 py-2"
                                wire:key="disp-eq-{{ $equipo->id }}">
                                <div class="text-sm text-gray-700">
                                    {{ $equipo->nombre }}
                                    <span class="block text-xs text-gray-500">{{ $equipo->marca }} · {{ $equipo->modelo }} · {{ $equipo->serie }}</span>
                                </div>
                                <button type="button" wire:click="asignarEquipo({{ $equipo->id }})"
                                    wire:loading.attr="disabled"
                                    class="text-xs px-3 py-1 bg-indigo-600 text-white rounded disabled:opacity-50">Asignar</button>
                            </div>
                        @empty
                            <p class="py-4 text-center text-sm text-gray-500">No hay equipos disponibles</p>
                        @endforelse
                    </div>
                    <div class="mt-3">{{ $libres->links(data: ['scrollTo' => false]) }}</div>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-danger-button x-on:click="$wire.modalEquipos = false">Cerrar</x-danger-button>
        </x-slot>
    </x-dialog-modal>

    {{-- Modal comprobante --}}
    <x-dialog-modal wire:model="upload">
        <x-slot name="title">Subir archivo de comprobante</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="uploadFile" class="py-6 text-center text-gray-500">
                <i class="fas fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="uploadFile">
                @if ($upload)
                    <form wire:submit="guardarArchivo" class="space-y-4" wire:key="form-{{ $cuaIdSeleccionado }}">
                        <input type="file" wire:model="archivo" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"
                            class="w-full text-sm text-gray-700">
                        @error('archivo')
                            <span class="text-sm text-red-600 block">{{ $message }}</span>
                        @enderror
                        <div wire:loading wire:target="archivo" class="text-sm text-blue-600">Subiendo archivo...</div>
                        <div class="flex justify-end gap-3">
                            <button type="button" x-on:click="$wire.upload = false"
                                class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md">Cancelar</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="archivo, guardarArchivo"
                                class="px-4 py-2 bg-blue-600 text-white rounded-md disabled:opacity-50">Subir archivo</button>
                        </div>
                    </form>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer"></x-slot>
    </x-dialog-modal>

    {{-- Modal actas: la firma se maneja en el navegador, sin peticiones --}}
    <x-dialog-modal wire:model="opciones">
        <x-slot name="title">Selección de Acta</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="abrirModalOpciones" class="py-8 text-center text-gray-500">
                <i class="fas fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="abrirModalOpciones">
                @if ($opciones && $cuaIdSeleccionado)
                    <div wire:key="firma-{{ $cuaIdSeleccionado }}-{{ $sesionFirma }}"
                        x-data="{
                            dibujando: false,
                            hayTrazo: false,
                            responsable: false,
                            receptor: false,
                            dos: {{ $totalColaboradores > 1 ? 'true' : 'false' }},
                            punto(e) {
                                const r = this.$refs.lienzo.getBoundingClientRect();
                                return [e.clientX - r.left, e.clientY - r.top];
                            },
                            iniciar(e) {
                                const c = this.$refs.lienzo;
                                if (c.width !== c.offsetWidth) {
                                    c.width = c.offsetWidth;
                                    c.height = c.offsetHeight;
                                    this.hayTrazo = false;
                                }
                                c.setPointerCapture(e.pointerId);
                                const ctx = c.getContext('2d');
                                ctx.lineWidth = 2;
                                ctx.lineCap = 'round';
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
                            guardar(tipo) {
                                if (!this.hayTrazo) return;
                                const campo = tipo === 'responsable' ? 'firmaResponsable' : 'firmaReceptor';
                                this.$wire.$set(campo, this.$refs.lienzo.toDataURL('image/png'), false);
                                this[tipo] = true;
                                this.limpiar();
                            }
                        }">

                        <div class="bg-white rounded-lg border border-dashed border-gray-300 p-2 mb-3" wire:ignore>
                            <canvas x-ref="lienzo" class="w-full cursor-crosshair rounded"
                                style="height: 250px; touch-action: none;"
                                x-on:pointerdown.prevent="iniciar($event)"
                                x-on:pointermove.prevent="mover($event)"
                                x-on:pointerup="dibujando = false"
                                x-on:pointercancel="dibujando = false"></canvas>
                        </div>

                        <div class="flex flex-wrap gap-2 justify-end mb-4 text-xs">
                            <button type="button" x-on:click="limpiar()"
                                class="px-3 py-1.5 bg-red-50 text-red-600 rounded">Limpiar</button>
                            <button type="button" x-on:click="guardar('responsable')" x-bind:disabled="!hayTrazo"
                                class="px-3 py-1.5 bg-blue-600 text-white rounded disabled:opacity-40">Firma responsable</button>
                            <button type="button" x-on:click="guardar('receptor')" x-bind:disabled="!hayTrazo"
                                class="px-3 py-1.5 bg-indigo-600 text-white rounded disabled:opacity-40">Firma receptor</button>
                        </div>

                        <p class="text-sm" x-bind:class="responsable ? 'text-green-700' : 'text-gray-500'"
                            x-text="responsable ? '✔ Firma responsable capturada' : 'Firma responsable pendiente'"></p>
                        <p class="text-sm mb-5" x-bind:class="receptor ? 'text-green-700' : 'text-gray-500'"
                            x-text="receptor ? '✔ Firma receptor capturada' : 'Firma receptor pendiente'"></p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <button type="button" wire:click="generar({{ $cuaIdSeleccionado }})"
                                wire:loading.attr="disabled"
                                x-bind:disabled="!(responsable && receptor)"
                                class="px-5 py-3 text-sm font-semibold rounded-xl shadow bg-green-600 text-white disabled:bg-gray-300 disabled:text-gray-500">
                                <i class="fas fa-sim-card"></i> Acta de Chip
                            </button>
                            <button type="button" wire:click="generarActaEquipo({{ $cuaIdSeleccionado }})"
                                wire:loading.attr="disabled"
                                x-bind:disabled="!(responsable && (receptor || !dos))"
                                class="px-5 py-3 text-sm font-semibold rounded-xl shadow bg-blue-600 text-white disabled:bg-gray-300 disabled:text-gray-500">
                                <i class="fas fa-tablet-alt"></i> Acta de Equipos / Medidor
                            </button>
                        </div>
                        <p wire:loading wire:target="generar, generarActaEquipo" class="mt-3 text-sm text-blue-600">
                            Generando acta...
                        </p>
                    </div>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <button type="button" x-on:click="$wire.opciones = false; $wire.cerrarModal()"
                class="px-4 py-2 text-sm text-gray-500">Cerrar</button>
        </x-slot>
    </x-dialog-modal>
</div>