<section class="rounded-2xl border border-gray-100 bg-white shadow-sm">
    <div class="border-b border-gray-100 p-5">
        <h2 class="font-semibold text-gray-900">Historial de ingresos</h2>
        <p class="text-xs text-gray-500">
            <span class="font-semibold tabular-nums text-gray-700">{{ number_format($ingresos->total()) }}</span> registro(s) ·
            <span class="font-semibold tabular-nums text-emerald-700">+{{ number_format($unidades) }}</span> unidad(es)
        </p>
    </div>

    @include('admin.indumentarias.partials.filtros-historial', [
        'placeholder' => 'Prenda, usuario u observación…',
        'ubicaciones' => $this->ubicaciones,
    ])

    <div class="relative overflow-x-auto">
        @include('admin.indumentarias.partials.cargando')

        <table class="w-full text-left text-sm text-gray-600">
            <thead class="bg-gray-50/70 text-xs font-semibold uppercase tracking-wide text-gray-500">
                <tr>
                    <th class="px-4 py-3">Fecha</th>
                    <th class="px-4 py-3">Prenda</th>
                    <th class="hidden px-4 py-3 md:table-cell">Bodega</th>
                    <th class="px-4 py-3 text-right">Cantidad</th>
                    <th class="hidden px-4 py-3 lg:table-cell">Registrado por</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                @forelse ($ingresos as $i)
                    <tr wire:key="ingreso-{{ $i->id }}" class="transition-colors hover:bg-gray-50/60">
                        <td class="whitespace-nowrap px-4 py-3">
                            <p class="font-medium text-gray-900">{{ $i->created_at?->format('d/m/Y') }}</p>
                            <p class="text-xs text-gray-400">{{ $i->created_at?->format('H:i') }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p class="text-gray-900">{{ $i->indumentaria?->nombre ?? 'Prenda eliminada' }}
                                @if ($i->indumentaria?->talla)
                                    <span class="ml-1 rounded border border-gray-200 px-1 text-[10px] font-semibold text-gray-600">{{ $i->indumentaria->talla }}</span>
                                @endif
                            </p>
                            @if ($i->observacion)
                                <p class="text-xs italic text-gray-500">{{ \Illuminate\Support\Str::limit($i->observacion, 80) }}</p>
                            @endif
                            <p class="text-xs text-gray-400 md:hidden">{{ $i->ubicacion?->nombre }}</p>
                        </td>
                        <td class="hidden px-4 py-3 md:table-cell">
                            <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-700">
                                <i class="fas fa-warehouse text-[10px] text-gray-400"></i> {{ $i->ubicacion?->nombre ?? '—' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right font-bold tabular-nums text-emerald-600">+{{ number_format($i->cantidad) }}</td>
                        <td class="hidden px-4 py-3 text-xs text-gray-500 lg:table-cell">{{ $i->user?->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-gray-400">
                            <i class="fas fa-box-open mb-2 text-3xl"></i>
                            <p class="text-sm">{{ $hayFiltros ? 'No hay ingresos con esos filtros.' : 'Aún no hay ingresos registrados.' }}</p>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($ingresos->hasPages())
        <div class="rounded-b-2xl border-t border-gray-100 bg-gray-50/50 px-4 py-3">{{ $ingresos->links() }}</div>
    @endif
</section>
