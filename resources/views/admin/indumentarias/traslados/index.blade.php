<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria', 'url' => route('admin.indumentarias.index')],
    ['name' => 'Traslados'],
]">

    @include('admin.indumentarias.partials.nav')
    @include('admin.indumentarias.partials.movimiento-script')

    @php
        $select = 'w-full rounded-lg text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500';
    @endphp

    <div class="space-y-5">
        <div>
            <h1 class="text-2xl font-bold text-gray-900">Traslados entre bodegas</h1>
            <p class="text-sm text-gray-500">Mueve stock nuevo o usado de una bodega a otra; cada prenda conserva su tipo de inventario.</p>
        </div>

        <form method="POST" action="{{ route('admin.indumentarias.traslados.store') }}"
            x-data="movimientoIndumentaria({
                catalogo: @js($catalogo),
                stock: @js($stock),
                ubicacion: @js(old('ubicacion_origen_id', $ubicaciones->count() === 1 ? $ubicaciones->first()->id : '')),
                items: @js(array_values(old('items', []))),
                validarStock: true,
                conTipo: true,
            })"
            x-on:submit="enviar($event)" class="space-y-5 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
            @csrf

            <h2 class="flex items-center gap-3 font-semibold text-gray-900">
                <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-50 text-sky-600"><i class="fas fa-truck-ramp-box"></i></span>
                Nuevo traslado
            </h2>

            @include('admin.indumentarias.partials.errores')

            <div class="grid grid-cols-1 items-end gap-4 md:grid-cols-12" x-data="{ destino: @js((string) old('ubicacion_destino_id', '')) }">
                <div class="md:col-span-4">
                    <label for="origen" class="mb-1 block text-sm font-medium text-gray-700">Origen <span class="text-rose-500">*</span></label>
                    <select id="origen" name="ubicacion_origen_id" x-model="ubicacion" required
                        x-on:change="if (destino === ubicacion) destino = ''"
                        @class([$select, 'border-gray-300' => !$errors->has('ubicacion_origen_id'), 'border-rose-400' => $errors->has('ubicacion_origen_id')])>
                        <option value="">Seleccione…</option>
                        @foreach ($ubicaciones as $u)
                            <option value="{{ $u->id }}">{{ $u->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="hidden justify-center pb-2 text-gray-400 md:col-span-1 md:flex"><i class="fas fa-arrow-right"></i></div>
                <div class="md:col-span-4">
                    <label for="destino" class="mb-1 block text-sm font-medium text-gray-700">Destino <span class="text-rose-500">*</span></label>
                    <select id="destino" name="ubicacion_destino_id" x-model="destino" required
                        @class([$select, 'border-gray-300' => !$errors->has('ubicacion_destino_id'), 'border-rose-400' => $errors->has('ubicacion_destino_id')])>
                        <option value="">Seleccione…</option>
                        @foreach ($destinos as $u)
                            <option value="{{ $u->id }}" :disabled="ubicacion === '{{ $u->id }}'">{{ $u->nombre }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label for="fecha" class="mb-1 block text-sm font-medium text-gray-700">Fecha <span class="text-rose-500">*</span></label>
                    <input id="fecha" type="date" name="fecha" required max="{{ now()->toDateString() }}"
                        value="{{ old('fecha', now()->toDateString()) }}"
                        @class([$select, 'border-gray-300' => !$errors->has('fecha'), 'border-rose-400' => $errors->has('fecha')])>
                </div>
            </div>

            @include('admin.indumentarias.partials.lineas', ['conTipo' => true, 'conStock' => true])

            <div>
                <label for="observacion" class="mb-1 block text-sm font-medium text-gray-700">Observación</label>
                <textarea id="observacion" name="observacion" rows="2" maxlength="1000" placeholder="Opcional"
                    class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('observacion') }}</textarea>
            </div>

            @include('admin.indumentarias.partials.pie-formulario', ['texto' => 'Registrar traslado', 'icono' => 'fa-truck-ramp-box'])
        </form>

        @livewire('traspasos-indumentaria-index')
    </div>
</x-admin-layout>
