<div class="flex items-center justify-end gap-1">
    <a href="{{ route('admin.cuadrillas.edit', $cuadrilla) }}" title="Editar" aria-label="Editar {{ $cuadrilla->cua_nombre }}"
        class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-500 hover:text-indigo-600 hover:bg-indigo-50 transition">
        <i class="fas fa-pen text-xs"></i>
    </a>
    <form action="{{ route('admin.cuadrillas.destroy', $cuadrilla) }}" method="POST"
        class="formularioEliminar inline" data-nombre="{{ $cuadrilla->cua_nombre }}">
        @csrf @method('DELETE')
        <button type="submit" title="Eliminar" aria-label="Eliminar {{ $cuadrilla->cua_nombre }}"
            class="w-8 h-8 inline-flex items-center justify-center rounded-lg text-gray-500 hover:text-red-600 hover:bg-red-50 transition">
            <i class="fas fa-trash text-xs"></i>
        </button>
    </form>
</div>
