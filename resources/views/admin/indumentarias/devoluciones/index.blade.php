<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria', 'url' => route('admin.indumentarias.index')],
    ['name' => 'Devoluciones'],
]">

    @include('admin.indumentarias.partials.nav')
    @include('admin.indumentarias.partials.movimiento-script')

    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Devoluciones de indumentaria</h1>
            <p class="text-sm text-gray-500">Registra lo que devuelve un colaborador: lo reutilizable vuelve al stock usado de la bodega y el resto se da de baja.</p>
        </div>

        {{-- ================= FORMULARIO ================= --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-3"
            x-data="movimientoIndumentaria({
                catalogo: @js($catalogo),
                ubicacion: @js(old('ubicacion_id', $ubicaciones->count() === 1 ? $ubicaciones->first()->id : '')),
                items: @js(array_values(old('items', []))),
                urlPendientes: @js(route('admin.indumentarias.devoluciones.pendientes', '__ID__')),
                empleado: @js(old('user_id') ? (int) old('user_id') : null),
            })"
            x-on:empleado-seleccionado.camel.window="cargarPendientes($event.detail.empleado.id)"
            x-on:empleado-limpiado.camel.window="limpiarPendientes()">

            <form method="POST" action="{{ route('admin.indumentarias.devoluciones.store') }}" x-on:submit="enviar($event)"
                class="space-y-5 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:col-span-2">
                @csrf

                <h2 class="flex items-center gap-3 font-semibold text-gray-900">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="fas fa-rotate-left"></i></span>
                    Nueva devolución
                </h2>

                @include('admin.indumentarias.partials.errores')

                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <span class="mb-1 block text-sm font-medium text-gray-700">Colaborador <span class="text-rose-500">*</span></span>
                        @livewire('empleado-buscador', ['seleccionado' => old('user_id') ? (int) old('user_id') : null, 'invalido' => $errors->has('user_id')])
                    </div>
                    <div>
                        <label for="ubicacion_id" class="mb-1 block text-sm font-medium text-gray-700">Bodega que recibe <span class="text-rose-500">*</span></label>
                        <select id="ubicacion_id" name="ubicacion_id" x-model="ubicacion" required
                            @class(['w-full rounded-lg text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-gray-300' => !$errors->has('ubicacion_id'), 'border-rose-400' => $errors->has('ubicacion_id')])>
                            <option value="">Seleccione…</option>
                            @foreach ($ubicaciones as $u)
                                <option value="{{ $u->id }}">{{ $u->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fecha_devolucion" class="mb-1 block text-sm font-medium text-gray-700">Fecha <span class="text-rose-500">*</span></label>
                        <input id="fecha_devolucion" type="date" name="fecha_devolucion" required max="{{ now()->toDateString() }}"
                            value="{{ old('fecha_devolucion', now()->toDateString()) }}"
                            @class(['w-full rounded-lg text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-gray-300' => !$errors->has('fecha_devolucion'), 'border-rose-400' => $errors->has('fecha_devolucion')])>
                    </div>
                </div>

                @include('admin.indumentarias.partials.lineas', ['conReutilizable' => true])

                <div>
                    <label for="observacion" class="mb-1 block text-sm font-medium text-gray-700">Observación</label>
                    <textarea id="observacion" name="observacion" rows="2" maxlength="1000" placeholder="Ej. estado de las prendas, motivo de la devolución…"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('observacion') }}</textarea>
                </div>

                @include('admin.indumentarias.partials.pie-formulario', ['texto' => 'Registrar devolución', 'icono' => 'fa-rotate-left'])
            </form>

            {{-- ================= EN PODER DEL COLABORADOR ================= --}}
            <aside class="h-fit rounded-2xl border border-gray-100 bg-white p-5 shadow-sm lg:sticky lg:top-20">
                <div class="mb-3 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold uppercase tracking-wide text-gray-500">En poder del colaborador</h2>
                    <i x-show="cargandoPendientes" class="fas fa-circle-notch fa-spin text-xs text-indigo-500"></i>
                </div>

                <p x-show="!empleadoCargado && !cargandoPendientes" class="text-sm text-gray-400">
                    Selecciona un colaborador para ver las prendas que tiene asignadas.
                </p>

                <template x-if="empleadoCargado && enPoder.length === 0">
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-800">
                        <i class="fas fa-circle-info"></i> No tiene prendas pendientes de devolución. Lo que registres se guardará como devolución histórica.
                    </p>
                </template>

                <template x-if="empleadoCargado && enPoder.length > 0">
                    <div>
                        <ul class="divide-y divide-gray-100">
                            <template x-for="p in enPoder" :key="p.id">
                                <li class="flex items-center justify-between gap-2 py-2">
                                    <div class="min-w-0">
                                        <p class="truncate text-sm text-gray-800" x-text="p.nombre" :title="p.nombre"></p>
                                        <p class="text-[11px] text-gray-400">Entregado <span x-text="p.entregado"></span> · devuelto <span x-text="p.devuelto"></span></p>
                                    </div>
                                    <button type="button" x-on:click="agregarPrenda(p.id, p.pendiente)" title="Agregar a la devolución"
                                        class="inline-flex shrink-0 items-center gap-1 rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700 transition hover:bg-indigo-100">
                                        <span x-text="p.pendiente"></span> <i class="fas fa-plus text-[10px]"></i>
                                    </button>
                                </li>
                            </template>
                        </ul>
                        <button type="button" x-on:click="devolverTodo()"
                            class="mt-3 w-full rounded-lg border border-indigo-200 px-3 py-2 text-xs font-medium text-indigo-700 transition hover:bg-indigo-50">
                            <i class="fas fa-angles-down"></i> Devolver todo
                        </button>
                    </div>
                </template>
            </aside>
        </div>

        {{-- ================= HISTORIAL ================= --}}
        @livewire('devolucion-indumentaria-index')
    </div>
</x-admin-layout>
