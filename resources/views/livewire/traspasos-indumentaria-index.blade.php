<section class="rounded-2xl border border-gray-100 bg-white shadow-sm">
    <div class="border-b border-gray-100 p-5">
        <h2 class="font-semibold text-gray-900">Historial de traslados</h2>
        <p class="text-xs text-gray-500"><span class="font-semibold tabular-nums text-gray-700">{{ number_format($traspasos->total()) }}</span> traslado(s)</p>
    </div>

    @include('admin.indumentarias.partials.filtros-historial', [
        'placeholder' => 'Prenda u observación…',
        'ubicaciones' => $this->ubicaciones,
    ])

    <div class="relative overflow-x-auto">
        @include('admin.indumentarias.partials.cargando')

        <table class="w-full text-left text-sm text-gray-600">
            <thead class="bg-gray-50/70 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Ruta</th>
                    <th class="px-4 py-3">Prendas</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($traspasos as $t)
                    <tr wire:key="traspaso-{{ $t->id }}" class="align-top transition-colors hover:bg-gray-50/60">
                        <td class="whitespace-nowrap px-4 py-3">
                            <p class="font-medium text-gray-900">{{ \Illuminate\Support\Carbon::make($t->fecha)?->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400">#{{ $t->id }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="rounded-full bg-gray-100 px-2 py-0.5 font-medium text-gray-700">{{ $t->origen?->nombre ?? '—' }}</span>
                                <i class="fas fa-arrow-right text-[10px] text-gray-400"></i>
                                <span class="rounded-full bg-sky-50 px-2 py-0.5 font-medium text-sky-700">{{ $t->destino?->nombre ?? '—' }}</span>
                            </div>
                            @if ($t->observacion)
                                <p class="mt-1 text-xs italic text-gray-500">{{ \Illuminate\Support\Str::limit($t->observacion, 80) }}</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <ul class="space-y-1">
                                @foreach ($t->detalles as $d)
                                    <li class="flex items-center gap-2 text-xs">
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
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-truck-ramp-box mb-2 text-3xl"></i>
                            <p class="text-sm">{{ $hayFiltros ? 'No hay traslados con esos filtros.' : 'Aún no hay traslados registrados.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($traspasos->hasPages())
        <div class="rounded-b-2xl border-t border-gray-100 bg-gray-50/50 px-4 py-3">{{ $traspasos->links() }}</div>
    @endif
</section>
