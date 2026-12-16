{{--
    Formulario compartido de crear / editar indumentaria.
    Variables: $indumentaria, $ubicaciones, $tipos, $tallasPorTipo, $colores,
               $stockNuevo, $stockUsado, $seleccionadas, $puedeEditarStock
--}}
@php
    $esEdicion = $indumentaria->exists;

    $inputClass = 'w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    $errorClass = 'border-rose-400 focus:border-rose-500 focus:ring-rose-500';

    $estadoInicial = [
        'tipo'          => old('tipo', $indumentaria->tipo ?? ''),
        'talla'         => old('talla', $indumentaria->talla ?? ''),
        'tallaOriginal' => $indumentaria->talla,
        'tallasPorTipo' => $tallasPorTipo,
        'imageUrl'      => $indumentaria->image_url,
        'imagenGuardada'=> $indumentaria->image_url,
        'seleccionadas' => collect(old('ubicaciones', $seleccionadas))->map(fn ($id) => (string) $id)->values(),
        'todas'         => $ubicaciones->pluck('id')->map(fn ($id) => (string) $id)->values(),
        'nuevo'         => $ubicaciones->mapWithKeys(fn ($u) => [$u->id => (int) old("stock_nuevo.{$u->id}", $stockNuevo[$u->id] ?? 0)]),
        'usado'         => $ubicaciones->mapWithKeys(fn ($u) => [$u->id => (int) old("stock_usado.{$u->id}", $stockUsado[$u->id] ?? 0)]),
        // Stock guardado: avisa si se intenta quitar una bodega que aún tiene existencias.
        'stockGuardado' => $ubicaciones->mapWithKeys(fn ($u) => [$u->id => (int) ($stockNuevo[$u->id] ?? 0) + (int) ($stockUsado[$u->id] ?? 0)]),
    ];
@endphp

<form x-data="formIndumentaria(@js($estadoInicial))" x-on:submit="enviando = true"
    action="{{ $esEdicion ? route('admin.indumentarias.update', $indumentaria) : route('admin.indumentarias.store') }}"
    method="POST" enctype="multipart/form-data" novalidate class="space-y-5">
    @csrf
    @if ($esEdicion)
        @method('PUT')
    @endif

    {{-- ================= ENCABEZADO ================= --}}
    <div class="flex flex-col gap-1">
        <h1 class="text-2xl font-bold text-gray-900">
            {{ $esEdicion ? 'Editar indumentaria' : 'Nueva indumentaria' }}
        </h1>
        <p class="text-sm text-gray-500">
            @if ($esEdicion)
                Actualiza los datos de <span class="font-medium text-gray-700">{{ $indumentaria->nombre }}</span> y su asignación a bodegas.
            @else
                Registra una prenda o EPP en el catálogo y asígnala a las bodegas donde se manejará.
            @endif
        </p>
    </div>

    @if ($errors->any())
        <div class="flex gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800" role="alert">
            <i class="fas fa-circle-exclamation mt-0.5"></i>
            <div>
                <p class="font-semibold">Revisa los siguientes campos:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-5 lg:grid-cols-3">

        {{-- ================= COLUMNA PRINCIPAL ================= --}}
        <div class="space-y-5 lg:col-span-2">

            {{-- Datos generales --}}
            <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-500">
                    <i class="fas fa-shirt text-indigo-500"></i> Datos generales
                </h2>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div class="md:col-span-2">
                        <label for="nombre" class="mb-1 block text-sm font-medium text-gray-700">
                            Nombre <span class="text-rose-500">*</span>
                        </label>
                        <input id="nombre" type="text" name="nombre" maxlength="255" required autofocus
                            value="{{ old('nombre', $indumentaria->nombre) }}" placeholder="Ej. Camisa manga larga corporativa"
                            @class([$inputClass, $errorClass => $errors->has('nombre')])>
                        @error('nombre')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="tipo" class="mb-1 block text-sm font-medium text-gray-700">
                            Tipo <span class="text-rose-500">*</span>
                        </label>
                        <select id="tipo" name="tipo" x-model="tipo" x-on:change="ajustarTalla()" required
                            @class([$inputClass, $errorClass => $errors->has('tipo')])>
                            <option value="">Seleccione un tipo</option>
                            @foreach ($tipos as $valor => $etiqueta)
                                <option value="{{ $valor }}">{{ $etiqueta }}</option>
                            @endforeach
                        </select>
                        @error('tipo')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="color" class="mb-1 block text-sm font-medium text-gray-700">Color</label>
                        <input id="color" type="text" name="color" maxlength="50" list="colores-existentes"
                            value="{{ old('color', $indumentaria->color) }}" placeholder="Ej. Azul marino"
                            @class([$inputClass, $errorClass => $errors->has('color')])>
                        <datalist id="colores-existentes">
                            @foreach ($colores as $color)
                                <option value="{{ $color }}"></option>
                            @endforeach
                        </datalist>
                        @error('color')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    {{-- Talla: botones según el tipo --}}
                    <div class="md:col-span-2">
                        <span class="mb-1 block text-sm font-medium text-gray-700">Talla</span>
                        <input type="hidden" name="talla" :value="talla">

                        <template x-if="!tipo">
                            <p class="rounded-lg border border-dashed border-gray-200 px-3 py-2 text-xs text-gray-400">
                                Selecciona primero el tipo de prenda.
                            </p>
                        </template>
                        <template x-if="tipo && tallas.length === 0">
                            <p class="rounded-lg border border-dashed border-gray-200 px-3 py-2 text-xs text-gray-400">
                                Este tipo no maneja talla.
                            </p>
                        </template>

                        <div x-show="tallas.length > 0" class="flex flex-wrap gap-2" role="radiogroup" aria-label="Talla">
                            <template x-for="opcion in tallas" :key="opcion">
                                <button type="button" role="radio" :aria-checked="talla === opcion"
                                    x-on:click="talla = talla === opcion ? '' : opcion" x-text="opcion"
                                    :class="talla === opcion
                                        ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm'
                                        : 'border-gray-200 bg-white text-gray-700 hover:border-indigo-300 hover:bg-indigo-50'"
                                    class="min-w-[2.75rem] rounded-lg border px-3 py-1.5 text-sm font-semibold transition"></button>
                            </template>
                        </div>
                        @error('talla')
                            <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
            </section>

            {{-- Inventario por bodega --}}
            <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                    <h2 class="flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-500">
                        <i class="fas fa-warehouse text-indigo-500"></i> Bodegas <span class="text-rose-500">*</span>
                    </h2>
                    @if ($ubicaciones->count() > 1)
                        <button type="button" x-on:click="alternarTodas()"
                            class="text-xs font-medium text-indigo-600 hover:underline"
                            x-text="seleccionadas.length === todas.length ? 'Quitar todas' : 'Seleccionar todas'"></button>
                    @endif
                </div>

                @unless ($puedeEditarStock)
                    <p class="mb-4 flex items-start gap-2 rounded-lg bg-sky-50 px-3 py-2 text-xs text-sky-800">
                        <i class="fas fa-circle-info mt-0.5"></i>
                        <span>Aquí solo asignas la prenda a las bodegas. Las existencias se cargan desde
                            <a href="{{ route('admin.indumentarias.ingresos.index') }}" class="font-semibold underline">Ingresos</a>.</span>
                    </p>
                @endunless

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    @forelse ($ubicaciones as $ubicacion)
                        @php $id = (string) $ubicacion->id; @endphp
                        <div class="rounded-xl border p-3 transition"
                            :class="seleccionadas.includes('{{ $id }}') ? 'border-indigo-300 bg-indigo-50/40 ring-1 ring-indigo-200' : 'border-gray-200 bg-white'">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input type="checkbox" name="ubicaciones[]" value="{{ $id }}" x-model="seleccionadas"
                                    class="h-4 w-4 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                                <span class="flex-1 text-sm font-medium text-gray-800">{{ $ubicacion->nombre }}</span>
                                @if (!$puedeEditarStock && $esEdicion)
                                    <span class="text-xs tabular-nums text-gray-500" title="Stock actual (nuevo / usado)">
                                        N {{ $stockNuevo[$ubicacion->id] ?? 0 }} · U {{ $stockUsado[$ubicacion->id] ?? 0 }}
                                    </span>
                                @endif
                            </label>

                            {{-- Aviso al quitar una bodega que aún tiene stock --}}
                            <p x-cloak x-show="!seleccionadas.includes('{{ $id }}') && stockGuardado['{{ $id }}'] > 0"
                                class="mt-2 flex items-center gap-1.5 text-xs text-amber-700">
                                <i class="fas fa-triangle-exclamation"></i>
                                Tiene <span x-text="stockGuardado['{{ $id }}']"></span> unidades: no podrá quitarse.
                            </p>

                            @if ($puedeEditarStock)
                                <div x-cloak x-show="seleccionadas.includes('{{ $id }}')" x-transition.opacity
                                    class="mt-3 grid grid-cols-2 gap-2">
                                    <div>
                                        <label for="nuevo-{{ $id }}" class="mb-0.5 block text-[11px] font-medium uppercase tracking-wide text-sky-700">Nuevo</label>
                                        <input id="nuevo-{{ $id }}" type="number" min="0" step="1" inputmode="numeric"
                                            name="stock_nuevo[{{ $id }}]" x-model.number="nuevo['{{ $id }}']"
                                            :disabled="!seleccionadas.includes('{{ $id }}')"
                                            @class([$inputClass, 'tabular-nums', $errorClass => $errors->has("stock_nuevo.{$id}")])>
                                    </div>
                                    <div>
                                        <label for="usado-{{ $id }}" class="mb-0.5 block text-[11px] font-medium uppercase tracking-wide text-amber-700">Usado</label>
                                        <input id="usado-{{ $id }}" type="number" min="0" step="1" inputmode="numeric"
                                            name="stock_usado[{{ $id }}]" x-model.number="usado['{{ $id }}']"
                                            :disabled="!seleccionadas.includes('{{ $id }}')"
                                            @class([$inputClass, 'tabular-nums', $errorClass => $errors->has("stock_usado.{$id}")])>
                                    </div>
                                </div>
                            @endif
                        </div>
                    @empty
                        <p class="text-sm text-gray-500">No tienes bodegas disponibles.</p>
                    @endforelse
                </div>

                @error('ubicaciones')
                    <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </section>
        </div>

        {{-- ================= COLUMNA LATERAL ================= --}}
        <div class="space-y-5">

            {{-- Imagen --}}
            <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
                <h2 class="mb-4 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-500">
                    <i class="fas fa-image text-indigo-500"></i> Imagen
                </h2>

                <input type="hidden" name="quitar_imagen" :value="quitarImagen ? 1 : 0">
                <input x-ref="archivo" id="image" type="file" name="image" accept="image/png,image/jpeg,image/webp"
                    class="sr-only" x-on:change="previsualizar($event.target.files[0])">

                <label for="image"
                    x-on:dragover.prevent="arrastrando = true" x-on:dragleave.prevent="arrastrando = false"
                    x-on:drop.prevent="soltar($event)"
                    :class="arrastrando ? 'border-indigo-400 bg-indigo-50' : 'border-gray-200 bg-gray-50 hover:border-indigo-300'"
                    class="relative flex aspect-square w-full cursor-pointer flex-col items-center justify-center overflow-hidden rounded-xl border-2 border-dashed text-center transition">
                    <img x-cloak x-show="imageUrl" :src="imageUrl" alt="Vista previa" class="absolute inset-0 h-full w-full object-cover">
                    <div x-show="!imageUrl" class="px-4 text-gray-400">
                        <i class="fas fa-cloud-arrow-up mb-2 text-3xl"></i>
                        <p class="text-sm font-medium text-gray-600">Arrastra una imagen o haz clic</p>
                        <p class="mt-1 text-xs">JPG, PNG o WEBP · máx. 2 MB</p>
                    </div>
                </label>

                <p x-cloak x-show="errorImagen" x-text="errorImagen" class="mt-2 text-xs text-rose-600"></p>
                @error('image')
                    <p class="mt-2 text-xs text-rose-600">{{ $message }}</p>
                @enderror

                <div x-cloak x-show="imageUrl" class="mt-3 flex gap-2">
                    <label for="image"
                        class="flex-1 cursor-pointer rounded-lg border border-gray-200 px-3 py-1.5 text-center text-xs font-medium text-gray-600 transition hover:bg-gray-50">
                        <i class="fas fa-arrows-rotate mr-1"></i> Cambiar
                    </label>
                    <button type="button" x-on:click="quitarImagenActual()"
                        class="flex-1 rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-medium text-rose-600 transition hover:bg-rose-50">
                        <i class="fas fa-trash mr-1"></i> Quitar
                    </button>
                </div>
            </section>

            {{-- Resumen --}}
            <section class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:sticky lg:top-20">
                <h2 class="mb-3 flex items-center gap-2 text-sm font-semibold uppercase tracking-wide text-gray-500">
                    <i class="fas fa-clipboard-check text-indigo-500"></i> Resumen
                </h2>
                <dl class="space-y-2 text-sm">
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-500">Tipo</dt>
                        <dd class="font-medium text-gray-800" x-text="tipoEtiqueta || '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-500">Talla</dt>
                        <dd class="font-medium text-gray-800" x-text="talla || '—'"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-gray-500">Bodegas</dt>
                        <dd class="font-medium tabular-nums text-gray-800" x-text="seleccionadas.length"></dd>
                    </div>
                    @if ($puedeEditarStock)
                        <div class="flex justify-between gap-2 border-t border-gray-100 pt-2">
                            <dt class="text-sky-700">Stock nuevo</dt>
                            <dd class="font-semibold tabular-nums text-sky-700" x-text="total(nuevo)"></dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-amber-700">Stock usado</dt>
                            <dd class="font-semibold tabular-nums text-amber-700" x-text="total(usado)"></dd>
                        </div>
                    @endif
                </dl>

                <div class="mt-5 flex flex-col gap-2">
                    <button type="submit" :disabled="enviando"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-60">
                        <i class="fas" :class="enviando ? 'fa-circle-notch fa-spin' : 'fa-floppy-disk'"></i>
                        <span x-text="enviando ? 'Guardando…' : @js($esEdicion ? 'Guardar cambios' : 'Registrar indumentaria')"></span>
                    </button>
                    <a href="{{ route('admin.indumentarias.index') }}"
                        class="rounded-lg border border-gray-200 px-4 py-2.5 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-50">
                        Cancelar
                    </a>
                </div>
            </section>
        </div>
    </div>
</form>

@push('js')
    <script>
        function formIndumentaria(estado) {
            const TIPOS = @js($tipos);
            const MAX_BYTES = 2 * 1024 * 1024;

            return {
                ...estado,
                enviando: false,
                arrastrando: false,
                quitarImagen: false,
                errorImagen: '',

                get tipoEtiqueta() {
                    return TIPOS[this.tipo] ?? '';
                },

                // Tallas del tipo; conserva una talla antigua que ya no esté en el catálogo.
                get tallas() {
                    const lista = [...(this.tallasPorTipo[this.tipo] ?? [])];
                    if (lista.length && this.tallaOriginal && !lista.includes(this.tallaOriginal)) {
                        lista.push(this.tallaOriginal);
                    }
                    return lista;
                },

                ajustarTalla() {
                    if (!this.tallas.includes(this.talla)) this.talla = '';
                },

                alternarTodas() {
                    this.seleccionadas = this.seleccionadas.length === this.todas.length ? [] : [...this.todas];
                },

                total(mapa) {
                    return this.seleccionadas
                        .reduce((suma, id) => suma + (parseInt(mapa[id]) || 0), 0)
                        .toLocaleString();
                },

                previsualizar(archivo) {
                    this.errorImagen = '';
                    if (!archivo) return;

                    if (!['image/jpeg', 'image/png', 'image/webp'].includes(archivo.type)) {
                        return this.rechazarImagen('Formato no permitido. Usa JPG, PNG o WEBP.');
                    }
                    if (archivo.size > MAX_BYTES) {
                        return this.rechazarImagen('La imagen supera los 2 MB.');
                    }

                    this.imageUrl = URL.createObjectURL(archivo);
                    this.quitarImagen = false;
                },

                rechazarImagen(mensaje) {
                    this.errorImagen = mensaje;
                    this.$refs.archivo.value = '';
                },

                soltar(evento) {
                    this.arrastrando = false;
                    const archivos = evento.dataTransfer.files;
                    if (!archivos.length) return;
                    this.$refs.archivo.files = archivos;
                    this.previsualizar(archivos[0]);
                },

                quitarImagenActual() {
                    this.$refs.archivo.value = '';
                    this.imageUrl = null;
                    this.errorImagen = '';
                    this.quitarImagen = !!this.imagenGuardada;
                },
            };
        }
    </script>
@endpush
