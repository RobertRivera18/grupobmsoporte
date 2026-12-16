<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria', 'url' => route('admin.indumentarias.index')],
    ['name' => 'Ingresos'],
]">

    @include('admin.indumentarias.partials.nav')
    @include('admin.indumentarias.partials.movimiento-script')

    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Ingresos de indumentaria</h1>
            <p class="text-sm text-gray-500">Registra la mercadería nueva que llega a una bodega; se suma al stock <b>nuevo</b>.</p>
        </div>

        <form method="POST" action="{{ route('admin.indumentarias.ingresos.store') }}"
            x-data="movimientoIndumentaria({
                catalogo: @js($catalogo),
                stock: @js($stock),
                ubicacion: @js(old('ubicacion_id', $ubicaciones->count() === 1 ? $ubicaciones->first()->id : '')),
                items: @js(array_values(old('items', []))),
            })"
            x-on:submit="enviar($event)" class="space-y-5 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            @csrf

            <h2 class="flex items-center gap-3 font-semibold text-gray-900">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><i class="fas fa-dolly"></i></span>
                Nuevo ingreso
            </h2>

            @include('admin.indumentarias.partials.errores')

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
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
                <div class="md:col-span-2">
                    <label for="observacion" class="mb-1 block text-sm font-medium text-gray-700">Observación</label>
                    <input id="observacion" type="text" name="observacion" maxlength="1000" value="{{ old('observacion') }}"
                        placeholder="Ej. factura, proveedor o guía de remisión"
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>
            </div>

            @include('admin.indumentarias.partials.lineas')

            @include('admin.indumentarias.partials.pie-formulario', ['texto' => 'Registrar ingreso', 'icono' => 'fa-dolly'])
        </form>

        @livewire('ingresos-indumentaria-index')
    </div>
</x-admin-layout>
