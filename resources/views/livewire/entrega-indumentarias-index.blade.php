<section class="rounded-2xl border border-gray-100 bg-white shadow-sm"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })">

    <div class="flex flex-col gap-3 border-b border-gray-100 p-5 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h2 class="font-semibold text-gray-900">Historial de entregas</h2>
            <p class="text-xs text-gray-500">
                <span class="font-semibold tabular-nums text-gray-700">{{ number_format($resumen->entregas ?? 0) }}</span> entrega(s) ·
                <span class="font-semibold tabular-nums text-gray-700">{{ number_format($resumen->unidades ?? 0) }}</span> unidad(es) ·
                <span class="font-semibold tabular-nums text-gray-700">{{ number_format($resumen->colaboradores ?? 0) }}</span> colaborador(es)
            </p>
        </div>
    </div>

    @include('admin.indumentarias.partials.filtros-historial', [
        'placeholder' => 'Colaborador, cédula o prenda…',
        'conOrigen' => true,
        'ubicaciones' => $this->ubicaciones,
    ])

    <div class="relative overflow-x-auto">
        @include('admin.indumentarias.partials.cargando')

        <table class="w-full text-left text-sm text-gray-600">
            <thead class="bg-gray-50/70 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Colaborador</th>
                    <th class="hidden px-4 py-3 md:table-cell">Bodega</th>
                    <th class="px-4 py-3">Prendas</th>
                    <th class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($entregas as $e)
                    <tr wire:key="entrega-{{ $e->id }}" class="align-top transition-colors hover:bg-gray-50/60">
                        <td class="whitespace-nowrap px-4 py-3">
                            <p class="font-medium text-gray-900">{{ \Illuminate\Support\Carbon::make($e->fecha_entrega)?->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400">#{{ $e->id }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $e->empleado?->name ?? '—' }}</p>
                            <p class="text-xs text-gray-400">{{ $e->empleado?->cedula }}</p>
                            @if ($e->es_historica)
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                    title="Generada automáticamente por una devolución sin entrega previa">
                                    <i class="fas fa-clock-rotate-left text-[10px]"></i> Histórica
                                </span>
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                <i class="fas fa-warehouse text-[10px] text-gray-400"></i> {{ $e->ubicacion?->nombre ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4 py-3" x-data="{ todo: false }">
                            <ul class="space-y-1">
                                @foreach ($e->detalles as $d)
                                    <li @if ($loop->index >= 3) x-show="todo" x-cloak @endif class="flex items-center gap-2 text-xs">
                                        <span class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-indigo-50 px-1.5 font-semibold tabular-nums text-indigo-700">{{ $d->cantidad }}</span>
                                        <span class="text-gray-700">{{ $d->indumentaria?->nombre ?? 'Prenda eliminada' }}</span>
                                        @if ($d->indumentaria?->talla)
                                            <span class="rounded border border-gray-200 px-1 text-[10px] font-semibold text-gray-600">{{ $d->indumentaria->talla }}</span>
                                        @endif
                                        <span @class(['rounded px-1.5 py-0.5 text-[10px] font-semibold', 'bg-sky-50 text-sky-700' => $d->tipo_inventario === 'nuevo', 'bg-amber-50 text-amber-700' => $d->tipo_inventario !== 'nuevo'])>
                                            {{ $d->tipo_inventario === 'nuevo' ? 'Nuevo' : 'Usado' }}
                                        </span>
                                    </li>
                                @endforeach
                            </ul>
                            @if ($e->detalles->count() > 3)
                                <button type="button" x-on:click="todo = !todo" class="mt-1 text-xs font-medium text-indigo-600 hover:underline"
                                    x-text="todo ? 'Ver menos' : @js('+' . ($e->detalles->count() - 3) . ' más')"></button>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex items-center justify-end gap-0.5">
                                <a href="{{ route('admin.indumentarias.entregas.acta', $e) }}" title="Descargar acta de entrega"
                                    class="rounded-lg p-2 text-gray-400 transition hover:bg-indigo-50 hover:text-indigo-600">
                                    <i class="fas fa-file-word"></i>
                                </a>
                                @unless ($e->es_historica)
                                    <button type="button" title="Anular entrega"
                                        x-on:click="Swal.fire({
                                            title: '¿Anular esta entrega?',
                                            html: @js('Entrega #' . $e->id . ' a <b>' . e($e->empleado?->name) . '</b>.<br><small>Las prendas vuelven al stock de ' . e($e->ubicacion?->nombre) . '.</small>'),
                                            icon: 'warning',
                                            showCancelButton: true,
                                            confirmButtonText: 'Sí, anular',
                                            cancelButtonText: 'Cancelar',
                                            confirmButtonColor: '#e11d48',
                                            reverseButtons: true,
                                        }).then((r) => { if (r.isConfirmed) $wire.eliminar({{ $e->id }}) })"
                                        class="rounded-lg p-2 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600">
                                        <i class="fas fa-trash text-xs"></i>
                                    </button>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-box-open mb-2 text-3xl"></i>
                            <p class="text-sm">{{ $hayFiltros ? 'No hay entregas con esos filtros.' : 'Aún no hay entregas registradas.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($entregas->hasPages())
        <div class="rounded-b-2xl border-t border-gray-100 bg-gray-50/50 px-4 py-3">{{ $entregas->links() }}</div>
    @endif
</section>
