<div class="flex shrink-0 items-center justify-end gap-0.5">
    <a href="{{ route('admin.areas.show', $area) }}" title="Ver indicadores"
        class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-indigo-600">
        <i class="fas fa-eye text-xs"></i>
    </a>
    @can('update', $area)
        <a href="{{ route('admin.areas.edit', $area) }}" title="Editar"
            class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-amber-600">
            <i class="fas fa-pen text-xs"></i>
        </a>
    @endcan
    @can('delete', $area)
        <button type="button" title="Eliminar"
            x-on:click="Swal.fire({
                title: '¿Eliminar el área?',
                html: @js('<b>' . e($area->nombre) . '</b><br><small>Solo se permite si no tiene indicadores ni auditorías asociadas.</small>'),
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Sí, eliminar',
                cancelButtonText: 'Cancelar',
                confirmButtonColor: '#e11d48',
                reverseButtons: true,
            }).then((r) => r.isConfirmed && $wire.eliminar({{ $area->id }}))"
            class="rounded-lg p-2 text-slate-400 transition hover:bg-rose-50 hover:text-rose-600">
            <i class="fas fa-trash text-xs"></i>
        </button>
    @endcan
</div>
