{{-- Formulario compartido de crear / editar auditoría. Requiere $auditoria. --}}
@php($editando = $auditoria->exists)
<form action="{{ $editando ? route('admin.auditorias.update', $auditoria) : route('admin.auditorias.store') }}" method="POST"
    x-data="{
        anio: @js((string) old('anio', $auditoria->anio)),
        inicio: @js(old('fecha_inicio', $auditoria->fecha_inicio?->format('Y-m-d'))),
        fin: @js(old('fecha_fin', $auditoria->fecha_fin?->format('Y-m-d'))),
        get dias() {
            if (!this.inicio || !this.fin) return null;
            const d = Math.round((new Date(this.fin) - new Date(this.inicio)) / 86400000) + 1;
            return d > 0 ? d : null;
        },
        alCambiarInicio() {
            if (this.inicio) this.anio = this.inicio.slice(0, 4);
            if (this.inicio && (!this.fin || this.fin < this.inicio)) this.fin = this.inicio;
        },
    }"
    class="space-y-6 rounded-2xl border border-gray-100 bg-white p-6 shadow-sm sm:p-8">
    @csrf
    @if ($editando) @method('PUT') @endif

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
        <div>
            <label for="anio" class="mb-1 block text-sm font-medium text-gray-700">Año</label>
            <input id="anio" type="number" name="anio" x-model="anio" min="2000" max="2100" required
                @class(['w-full rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-rose-300' => $errors->has('anio'), 'border-gray-300' => !$errors->has('anio')])>
            @error('anio') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="fecha_inicio" class="mb-1 block text-sm font-medium text-gray-700">Fecha de inicio</label>
            <input id="fecha_inicio" type="date" name="fecha_inicio" x-model="inicio" x-on:change="alCambiarInicio()" required
                @class(['w-full rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-rose-300' => $errors->has('fecha_inicio'), 'border-gray-300' => !$errors->has('fecha_inicio')])>
            @error('fecha_inicio') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="fecha_fin" class="mb-1 block text-sm font-medium text-gray-700">Fecha de fin</label>
            <input id="fecha_fin" type="date" name="fecha_fin" x-model="fin" :min="inicio" required
                @class(['w-full rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500', 'border-rose-300' => $errors->has('fecha_fin'), 'border-gray-300' => !$errors->has('fecha_fin')])>
            @error('fecha_fin') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <p class="flex items-center gap-2 rounded-xl bg-indigo-50/60 px-4 py-3 text-sm text-indigo-700" x-show="dias" x-cloak>
        <i class="fas fa-circle-info"></i>
        <span>La auditoría durará <b x-text="dias"></b> <span x-text="dias === 1 ? 'día' : 'días'"></span>.</span>
    </p>

    <div class="flex flex-col-reverse gap-3 border-t border-gray-100 pt-5 sm:flex-row sm:items-center sm:justify-end">
        <a href="{{ $editando ? route('admin.auditorias.show', $auditoria) : route('admin.auditorias.index') }}"
            class="rounded-xl px-4 py-2 text-center text-sm font-medium text-gray-600 transition hover:bg-gray-100">Cancelar</a>
        <button type="submit"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
            <i class="fas fa-check"></i> {{ $editando ? 'Guardar cambios' : 'Crear auditoría' }}
        </button>
    </div>
</form>
