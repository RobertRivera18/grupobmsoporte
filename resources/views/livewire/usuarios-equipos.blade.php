<div>
    <div class="max-w-9xl mx-auto px-2 sm:px-4 md:px-6 lg:px-8 py-6">
        <x-table-responsive>
            <div class="px-3 sm:px-6 py-3 flex items-center gap-3">
                <input wire:model.live.debounce.400ms="search"
                    class="flex-1 text-sm form-input shadow-sm rounded-full border-gray-300 focus:ring-indigo-500 focus:border-indigo-500"
                    placeholder="Buscar por usuario, cédula, equipo o serie">
                <i wire:loading.delay class="fa fa-spinner fa-spin text-indigo-600"></i>
            </div>

            <div class="hidden md:grid grid-cols-4 gap-4 px-4 py-3 bg-gray-50 text-xs font-medium text-gray-500 uppercase">
                <span>Nombres</span>
                <span>Rol</span>
                <span>Equipos asignados</span>
                <span>Acciones</span>
            </div>

            <div class="divide-y divide-gray-200 bg-white"
                wire:loading.class.delay="opacity-60" wire:target="search, gotoPage, nextPage, previousPage">
                @forelse ($users as $user)
                    <div wire:key="user-{{ $user->id }}"
                        class="grid grid-cols-1 md:grid-cols-4 gap-3 md:gap-4 p-4 hover:bg-gray-50">

                        <div class="min-w-0">
                            <div class="text-sm font-semibold text-gray-900">{{ $user->name }}</div>
                            <div class="text-sm text-gray-600 truncate">{{ $user->email }}</div>
                        </div>

                        <div>
                            @if ($user->roles->isNotEmpty())
                                <span class="bg-blue-100 text-blue-800 text-xs font-medium px-2.5 py-0.5 rounded">
                                    {{ $user->roles->pluck('name')->join(', ') }}
                                </span>
                            @else
                                <span class="text-gray-400 text-xs">Sin rol</span>
                            @endif
                        </div>

                        <div class="flex flex-col gap-1">
                            @forelse ($user->equipos as $equipo)
                                <div class="flex items-center justify-between md:justify-start gap-2"
                                    wire:key="eq-{{ $user->id }}-{{ $equipo->id }}">
                                    <span class="text-xs text-gray-700">{{ $equipo->nombre }} - {{ $equipo->marca }} - {{ $equipo->serie }}</span>
                                    <button type="button" class="text-red-500 text-xs p-1 disabled:opacity-40"
                                        wire:click="eliminarEquipo({{ $user->id }}, {{ $equipo->id }})"
                                        wire:confirm="¿Quitar este equipo al usuario?"
                                        wire:loading.attr="disabled" title="Eliminar equipo">❌</button>
                                </div>
                            @empty
                                <span class="text-gray-400 text-xs">Sin equipos</span>
                            @endforelse
                            <button type="button" class="self-start text-indigo-600 text-xs hover:underline"
                                x-on:click="$wire.open = true; $wire.agregarEquipo({{ $user->id }})">+ Agregar</button>
                        </div>

                        <div class="flex flex-wrap items-center gap-4 text-lg">
                            <button type="button" title="Generar acta" class="text-blue-500 disabled:opacity-40"
                                wire:click="generar({{ $user->id }})" wire:loading.attr="disabled">
                                <i class="fa fa-file-word" wire:loading.remove wire:target="generar({{ $user->id }})"></i>
                                <i class="fa fa-spinner fa-spin" wire:loading wire:target="generar({{ $user->id }})"></i>
                            </button>
                            {{-- Se abre sin consultar al servidor --}}
                            <button type="button" title="Firmar y descargar" class="text-purple-600"
                                x-on:click="$wire.user_id_firma = {{ $user->id }}; $wire.modalFirma = true">
                                <i class="fa fa-signature"></i>
                            </button>
                            <button type="button" title="Subir comprobante" class="text-yellow-500"
                                x-on:click="$wire.$set('upload', true, false); $wire.uploadFile({{ $user->id }})">
                                <i class="fa fa-image"></i>
                            </button>
                            <button type="button" title="Descargar documentos" class="text-red-500"
                                x-on:click="$wire.descargar = true; $wire.abrirModalDescargas({{ $user->id }})">
                                <i class="fa fa-download"></i>
                            </button>

                            @if ($user->qr_codigo)
                                <div class="relative inline-block">
                                    <img class="w-16 h-16 rounded border bg-white shadow-sm" loading="lazy"
                                        src="{{ asset('storage/' . $user->qr_codigo) }}?v={{ $user->updated_at?->timestamp }}"
                                        alt="QR de {{ $user->name }}">
                                    <button type="button" title="Regenerar QR"
                                        class="absolute -top-1 -right-1 bg-indigo-600 text-white rounded-full w-5 h-5 flex items-center justify-center disabled:opacity-40"
                                        wire:click="generar_qr({{ $user->id }})" wire:loading.attr="disabled">
                                        <i class="fa fa-sync-alt text-[10px]" wire:loading.class="fa-spin"
                                            wire:target="generar_qr({{ $user->id }})"></i>
                                    </button>
                                </div>
                            @else
                                <button type="button" title="Generar QR" class="text-blue-500 disabled:opacity-40"
                                    wire:click="generar_qr({{ $user->id }})" wire:loading.attr="disabled">
                                    <i class="fa fa-qrcode"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="px-6 py-4 text-center text-gray-500">
                        No hay ningún registro que coincida con la búsqueda.
                    </div>
                @endforelse
            </div>

            <div class="px-4 py-4">{{ $users->links() }}</div>
        </x-table-responsive>
    </div>

    {{-- Modal equipos: solo consulta la BD cuando está abierto --}}
    <x-dialog-modal wire:model="open">
        <x-slot name="title">Equipos Disponibles</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="agregarEquipo" class="py-8 text-center text-gray-500">
                <i class="fa fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="agregarEquipo">
                @if ($open)
                    @php($libres = $this->equiposDisponibles)
                    <input wire:model.live.debounce.400ms="searchEquipos"
                        class="w-full text-sm border-gray-300 rounded-full px-4 py-2 mb-3"
                        placeholder="Buscar por nombre, serie, marca o modelo">
                    <div class="divide-y divide-gray-100">
                        @forelse ($libres as $equipo)
                            <div class="flex justify-between items-center gap-3 py-2" wire:key="libre-{{ $equipo->id }}">
                                <div class="text-sm text-gray-700">
                                    {{ $equipo->nombre }}
                                    <span class="block text-xs text-gray-500">{{ $equipo->marca }} · {{ $equipo->modelo }} · {{ $equipo->serie }}</span>
                                </div>
                                <button type="button" wire:click="asignarEquipo({{ $equipo->id }})"
                                    wire:loading.attr="disabled"
                                    class="text-xs px-3 py-1 bg-indigo-600 text-white rounded disabled:opacity-50">Asignar</button>
                            </div>
                        @empty
                            <p class="py-4 text-center text-sm text-gray-500">No hay equipos disponibles para asignar</p>
                        @endforelse
                    </div>
                    <div class="mt-3">{{ $libres->links(data: ['scrollTo' => false]) }}</div>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-danger-button x-on:click="$wire.open = false">Cerrar</x-danger-button>
        </x-slot>
    </x-dialog-modal>

    {{-- Modal comprobante --}}
    <x-dialog-modal wire:model="upload">
        <x-slot name="title">Subir archivo de comprobante</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="uploadFile" class="py-6 text-center text-gray-500">
                <i class="fa fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="uploadFile">
                @if ($upload)
                    <form wire:submit="guardarArchivo" class="space-y-4" wire:key="form-{{ $userIdSeleccionado }}">
                        <input type="file" wire:model="archivo" accept=".pdf,.doc,.docx,.png,.jpg,.jpeg"
                            class="w-full text-sm text-gray-700">
                        @error('archivo')
                            <span class="text-sm text-red-600 block">{{ $message }}</span>
                        @enderror
                        <div wire:loading wire:target="archivo" class="text-sm text-blue-600">Subiendo archivo...</div>
                        <div class="flex justify-end gap-3">
                            <button type="button" x-on:click="$wire.$set('upload', false, false)"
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

    {{-- Modal descargas --}}
    <x-dialog-modal wire:model="descargar">
        <x-slot name="title">Descargar documentos</x-slot>

        <x-slot name="content">
            <div wire:loading.block wire:target="abrirModalDescargas" class="py-6 text-center text-gray-500">
                <i class="fa fa-spinner fa-spin"></i> Cargando...
            </div>
            <div wire:loading.remove wire:target="abrirModalDescargas" class="space-y-3">
                @if ($tieneFirma)
                    <button type="button" wire:click="descargarFirma" wire:loading.attr="disabled"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-lg border hover:bg-gray-100">
                        <i class="fa fa-file-signature text-green-600 text-xl"></i>
                        <span class="font-semibold">Acta firmada digitalmente</span>
                    </button>
                @endif
                @if ($tieneComprobante)
                    <button type="button" wire:click="descargarComprobante" wire:loading.attr="disabled"
                        class="w-full flex items-center gap-3 px-4 py-3 rounded-lg border hover:bg-gray-100">
                        <i class="fa fa-file-upload text-blue-600 text-xl"></i>
                        <span class="font-semibold">Comprobante cargado manualmente</span>
                    </button>
                @endif
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-secondary-button x-on:click="$wire.descargar = false">Cerrar</x-secondary-button>
        </x-slot>
    </x-dialog-modal>

    {{-- Modal firma --}}
    <x-dialog-modal wire:model="modalFirma">
        <x-slot name="title">Capturar Firma del Usuario</x-slot>

        <x-slot name="content">
            <div class="flex flex-col items-center"
                x-data="{
                    pad: null,
                    guardando: false,
                    preparar() {
                        // Espera a que termine la animación del modal para medir el lienzo
                        setTimeout(() => {
                            const c = this.$refs.canvas;
                            const ratio = Math.max(window.devicePixelRatio || 1, 1);
                            c.width = c.offsetWidth * ratio;
                            c.height = c.offsetHeight * ratio;
                            c.getContext('2d').scale(ratio, ratio);
                            this.pad ??= new SignaturePad(c, { backgroundColor: 'rgb(255,255,255)' });
                            this.pad.clear();
                        }, 350);
                    },
                    async guardar() {
                        if (!this.pad || this.pad.isEmpty()) {
                            alert('Por favor dibuje su firma antes de guardar.');
                            return;
                        }
                        this.guardando = true;
                        try {
                            await this.$wire.guardarYDescargarFirmado(this.pad.toDataURL('image/png'));
                        } finally {
                            this.guardando = false;
                        }
                    }
                }"
                x-init="$watch('$wire.modalFirma', abierto => abierto && preparar())">

                <p class="text-sm text-gray-600 mb-3 text-center">
                    Dibuje la firma dentro del recuadro usando el mouse o pantalla táctil.
                </p>

                <div wire:ignore class="w-full max-w-md border-2 border-dashed border-gray-400 rounded-lg bg-white overflow-hidden">
                    <canvas x-ref="canvas" class="w-full h-48 touch-none cursor-crosshair block"></canvas>
                </div>

                <div class="flex gap-3 mt-4 w-full justify-between">
                    <button type="button" x-on:click="pad?.clear()" title="Limpiar"
                        class="px-3 py-1.5 bg-gray-200 text-gray-700 text-xs font-semibold rounded">
                        <i class="fa fa-eraser"></i> Limpiar
                    </button>
                    <button type="button" x-on:click="guardar()" x-bind:disabled="guardando"
                        class="px-4 py-2 bg-indigo-600 text-white text-xs font-semibold rounded disabled:opacity-50"
                        x-text="guardando ? 'Generando...' : 'Guardar y Descargar Firmado'"></button>
                </div>
            </div>
        </x-slot>

        <x-slot name="footer">
            <x-danger-button x-on:click="$wire.modalFirma = false">Cancelar</x-danger-button>
        </x-slot>
    </x-dialog-modal>

    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/signature_pad@4.1.7/dist/signature_pad.umd.min.js"></script>
    @endpush
</div>