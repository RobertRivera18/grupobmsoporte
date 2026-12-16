<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria', 'url' => route('admin.indumentarias.index')],
    ['name' => 'Entregas'],
]">

    @include('admin.indumentarias.partials.nav')
    @include('admin.indumentarias.partials.movimiento-script')

    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Entregas de indumentaria</h1>
            <p class="text-sm text-gray-500">Registra la entrega de prendas a un colaborador; el stock se descuenta de la bodega elegida.</p>
        </div>

        {{-- ================= FORMULARIO ================= --}}
        <section x-data="{ abierto: true }"
            class="rounded-2xl border border-gray-100 bg-white shadow-sm">
            <button type="button" x-on:click="abierto = !abierto" :aria-expanded="abierto"
                class="flex w-full items-center justify-between gap-3 px-5 py-4 text-left">
                <span class="flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600"><i class="fas fa-hand-holding"></i></span>
                    <span class="font-semibold text-gray-900">Nueva entrega</span>
                </span>
                <i class="fas fa-chevron-down text-xs text-gray-400 transition" :class="abierto && 'rotate-180'"></i>
            </button>

            <form x-show="abierto" x-collapse method="POST" action="{{ route('admin.indumentarias.entregas.store') }}"
                x-data="movimientoIndumentaria({
                    catalogo: @js($catalogo),
                    stock: @js($stock),
                    ubicacion: @js(old('ubicacion_id', $ubicaciones->count() === 1 ? $ubicaciones->first()->id : '')),
                    items: @js(array_values(old('items', []))),
                    validarStock: true,
                    conTipo: true,
                })"
                x-on:submit="enviar($event)" class="space-y-5 border-t border-gray-100 p-5">
                @csrf

                @include('admin.indumentarias.partials.errores')

                <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                    <div class="md:col-span-2">
                        <span class="mb-1 block text-sm font-medium text-gray-700">Colaborador <span class="text-rose-500">*</span></span>
                        @livewire('empleado-buscador', ['seleccionado' => old('user_id') ? (int) old('user_id') : null, 'invalido' => $errors->has('user_id')])
                    </div>
                    <div>
                        <label for="ubicacion_id" class="mb-1 block text-sm font-medium text-gray-700">Bodega <span class="text-rose-500">*</span></label>
                        <select id="ubicacion_id" name="ubicacion_id" x-model="ubicacion" required
                            @class(['w-full rounded-lg text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-gray-300' => !$errors->has('ubicacion_id'), 'border-rose-400' => $errors->has('ubicacion_id')])>
                            <option value="">Seleccione…</option>
                            @foreach ($ubicaciones as $u)
                                <option value="{{ $u->id }}">{{ $u->nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="fecha_entrega" class="mb-1 block text-sm font-medium text-gray-700">Fecha <span class="text-rose-500">*</span></label>
                        <input id="fecha_entrega" type="date" name="fecha_entrega" required max="{{ now()->toDateString() }}"
                            value="{{ old('fecha_entrega', now()->toDateString()) }}"
                            @class(['w-full rounded-lg text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-gray-300' => !$errors->has('fecha_entrega'), 'border-rose-400' => $errors->has('fecha_entrega')])>
                    </div>
                </div>

                @include('admin.indumentarias.partials.lineas', ['conTipo' => true, 'conStock' => true])

                <div>
                    <label for="observacion" class="mb-1 block text-sm font-medium text-gray-700">Observación</label>
                    <textarea id="observacion" name="observacion" rows="2" maxlength="1000" placeholder="Opcional"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('observacion') }}</textarea>
                </div>

                @include('admin.indumentarias.partials.pie-formulario', ['texto' => 'Registrar entrega', 'icono' => 'fa-hand-holding'])
            </form>
        </section>

        {{-- ================= HISTORIAL ================= --}}
        @livewire('entrega-indumentarias-index')
    </div>
</x-admin-layout>
