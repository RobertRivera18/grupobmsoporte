<section class="rounded-2xl border border-gray-100 bg-white shadow-sm">

    <div class="border-b border-gray-100 p-5">
        <h2 class="font-semibold text-gray-900">Historial de devoluciones</h2>
        <p class="text-xs text-gray-500">
            <span class="font-semibold tabular-nums text-gray-700">{{ number_format($resumen->devoluciones ?? 0) }}</span> devolución(es) ·
            <span class="font-semibold tabular-nums text-emerald-700">{{ number_format($resumen->reutilizables ?? 0) }}</span> reutilizable(s) ·
            <span class="font-semibold tabular-nums text-rose-700">{{ number_format($resumen->bajas ?? 0) }}</span> de baja
        </p>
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
                    <th class="px-4 py-3">Prendas devueltas</th>
                    <th class="px-4 py-3 text-right"><span class="sr-only">Acciones</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($devoluciones as $dev)
                    <tr wire:key="devolucion-{{ $dev->id }}" class="align-top transition-colors hover:bg-gray-50/60">
                        <td class="whitespace-nowrap px-4 py-3">
                            <p class="font-medium text-gray-900">{{ \Illuminate\Support\Carbon::make($dev->fecha_devolucion)?->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400">#{{ $dev->id }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $dev->usuario?->name ?? '—' }}</p>
                            <p class="text-xs text-gray-400">{{ $dev->usuario?->cedula }}</p>
                            @if ($dev->es_historica)
                                <span class="mt-1 inline-flex items-center gap-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700"
                                    title="Incluye prendas que no tenían una entrega registrada en el sistema">
                                    <i class="fas fa-clock-rotate-left text-[10px]"></i> Histórica
                                </span>
                            @endif
                            @if ($dev->observacion)
                                <p class="mt-1 max-w-xs text-xs italic text-gray-500" title="{{ $dev->observacion }}">“{{ \Illuminate\Support\Str::limit($dev->observacion, 80) }}”</p>
                            @endif
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                <i class="fas fa-warehouse text-[10px] text-gray-400"></i> {{ $dev->ubicacion?->nombre ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4 py-3">
                            <ul class="space-y-1">
                                @foreach ($dev->detalles as $d)
                                    <li class="flex flex-wrap items-center gap-2 text-xs">
                                        <span class="inline-flex h-5 min-w-[1.25rem] items-center justify-center rounded-full bg-gray-100 px-1.5 font-semibold tabular-nums text-gray-700">{{ $d->cantidad }}</span>
                                        <span class="text-gray-700">{{ $d->indumentaria?->nombre ?? 'Prenda eliminada' }}</span>
                                        @if ($d->indumentaria?->talla)
                                            <span class="rounded border border-gray-200 px-1 text-[10px] font-semibold text-gray-600">{{ $d->indumentaria->talla }}</span>
                                        @endif
                                        @if ($d->cantidad_reutilizable > 0)
                                            <span class="rounded bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-700" title="Reutilizable (vuelve al stock usado)">
                                                <i class="fas fa-recycle"></i> {{ $d->cantidad_reutilizable }}
                                            </span>
                                        @endif
                                        @if ($d->cantidad_baja > 0)
                                            <span class="rounded bg-rose-50 px-1.5 py-0.5 text-[10px] font-semibold text-rose-700" title="Dado de baja">
                                                <i class="fas fa-ban"></i> {{ $d->cantidad_baja }}
                                            </span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end">
                                <a href="{{ route('admin.indumentarias.devoluciones.acta', $dev) }}" title="Descargar acta de devolución"
                                    class="rounded-lg p-2 text-gray-400 transition hover:bg-indigo-50 hover:text-indigo-600">
                                    <i class="fas fa-file-word"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-box-open mb-2 text-3xl"></i>
                            <p class="text-sm">{{ $hayFiltros ? 'No hay devoluciones con esos filtros.' : 'Aún no hay devoluciones registradas.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($devoluciones->hasPages())
        <div class="rounded-b-2xl border-t border-gray-100 bg-gray-50/50 px-4 py-3">{{ $devoluciones->links() }}</div>
    @endif
</section>
