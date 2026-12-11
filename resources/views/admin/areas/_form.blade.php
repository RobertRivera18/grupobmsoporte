@php $editando = $area->exists; @endphp

<form action="{{ $editando ? route('admin.areas.update', $area) : route('admin.areas.store') }}" method="POST"
    x-data="{ enviando: false }" x-on:submit="enviando = true"
    class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    @csrf
    @if ($editando)
        @method('PUT')
    @endif

    <div class="space-y-6 p-6 sm:p-8">
        <div>
            <label for="nombre" class="mb-1.5 block text-sm font-semibold text-slate-700">
                Nombre del área <span class="text-rose-500">*</span>
            </label>
            <input id="nombre" type="text" name="nombre" value="{{ old('nombre', $area->nombre) }}" required maxlength="255" autofocus
                placeholder="Ej. TALENTO HUMANO"
                class="w-full rounded-xl px-4 py-2.5 text-sm uppercase shadow-sm focus:ring-indigo-500 @error('nombre') border-rose-400 focus:border-rose-500 @else border-slate-300 focus:border-indigo-500 @enderror">
            <p class="mt-1 text-xs text-slate-400">Se guarda en mayúsculas y debe ser único.</p>
            @error('nombre')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div wire:ignore>
            <label for="responsable_id" class="mb-1.5 block text-sm font-semibold text-slate-700">Responsable</label>
            <select id="responsable_id" name="responsable_id" placeholder="Buscar por nombre o correo…">
                <option value="">Sin responsable</option>
                @foreach ($responsables as $u)
                    <option value="{{ $u->id }}" @selected((int) old('responsable_id', $area->responsable_id) === $u->id)>
                        {{ $u->name }} — {{ $u->email }}
                    </option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">El responsable puede consultar el área y registrar sus indicadores.</p>
            @error('responsable_id')
                <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        @if ($editando)
            <div class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-xs text-slate-600">
                <i class="fas fa-circle-info mt-0.5 text-slate-400"></i>
                <p>Esta área tiene <b>{{ $area->indicadores_count }}</b> indicador(es). Cambiar el nombre no afecta su histórico de seguimiento.</p>
            </div>
        @endif
    </div>

    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50/60 px-6 py-4 sm:flex-row sm:justify-end sm:px-8">
        <a href="{{ route('admin.areas.index') }}"
            class="rounded-xl px-4 py-2.5 text-center text-sm font-medium text-slate-600 transition hover:bg-slate-100">Cancelar</a>
        <button type="submit" x-bind:disabled="enviando"
            class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-wait disabled:opacity-70">
            <i class="fas" x-bind:class="enviando ? 'fa-circle-notch fa-spin' : 'fa-floppy-disk'"></i>
            {{ $editando ? 'Guardar cambios' : 'Crear área' }}
        </button>
    </div>
</form>

@push('js')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (window.TomSelect) {
                new TomSelect('#responsable_id', {
                    allowEmptyOption: true,
                    maxOptions: 300,
                    searchField: ['text'],
                });
            }
        });
    </script>
@endpush
