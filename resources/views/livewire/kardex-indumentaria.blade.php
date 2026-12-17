@php
    $totales = [
        'entregado' => $this->saldo->sum('entregado'),
        'devuelto'  => $this->saldo->sum('devuelto'),
        'pendiente' => $this->saldo->sum('pendiente'),
    ];
@endphp

<div class="space-y-5">
    <div>
        <h1 class="text-2xl font-bold text-gray-900">Kárdex por colaborador</h1>
        <p class="text-sm text-gray-500">Consulta qué prendas tiene un colaborador en su poder y el historial de entregas y devoluciones.</p>
    </div>

    {{-- ================= BUSCADOR ================= --}}
    <div class="rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
        @if ($this->colaborador)
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-lg font-semibold text-white">
                        {{ mb_strtoupper(mb_substr($this->colaborador->name, 0, 1)) }}
                    </span>
                    <div>
                        <p class="font-semibold text-gray-900">{{ $this->colaborador->name }}</p>
                        <p class="text-xs text-gray-500">C.I. {{ $this->colaborador->cedula ?? '—' }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    @can('Gestion EPP')
                        <a href="{{ route('admin.indumentarias.entregas.index') }}"
                            class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-50">
                            <i class="fas fa-hand-holding"></i> Nueva entrega
                        </a>
                    @endcan
                    <button type="button" wire:click="limpiarColaborador"
                        class="inline-flex items-center gap-1.5 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-600 transition hover:bg-gray-50">
                        <i class="fas fa-arrows-rotate"></i> Cambiar colaborador
                    </button>
                </div>
            </div>
        @else
            <div class="relative" x-data="{ abierto: false }" x-on:click.outside="abierto = false">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400"><i class="fas fa-search text-xs"></i></span>
                <input type="search" wire:model.live.debounce.300ms="search" autofocus x-on:focus="abierto = true" x-on:input="abierto = true"
                    placeholder="Buscar colaborador por nombre o cédula…" aria-label="Buscar colaborador"
                    class="w-full rounded-lg border border-gray-200 bg-gray-50 py-2.5 pl-9 pr-8 text-sm transition focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-500/20">
                <span wire:loading.delay wire:target="search" class="absolute inset-y-0 right-0 flex items-center pr-3 text-indigo-500">
                    <i class="fas fa-circle-notch fa-spin text-xs"></i>
                </span>

                @if (mb_strlen(trim($search)) >= 2)
                    <div x-show="abierto" class="absolute z-30 mt-1 max-h-72 w-full overflow-auto rounded-lg border border-gray-200 bg-white shadow-lg">
                        @forelse ($this->colaboradores as $user)
                            <button type="button" wire:key="col-{{ $user->id }}" wire:click="seleccionarColaborador({{ $user->id }})"
                                class="flex w-full items-center justify-between gap-3 px-3 py-2 text-left text-sm hover:bg-indigo-50">
                                <span class="truncate text-gray-800">{{ $user->name }}
                                    <span class="ml-1 text-xs text-gray-400">{{ $user->cedula }}</span>
                                </span>
                                @if ($user->entregas_indumentaria_count)
                                    <span class="shrink-0 rounded-full bg-indigo-50 px-2 py-0.5 text-[11px] font-medium text-indigo-700">{{ $user->entregas_indumentaria_count }} entrega(s)</span>
                                @endif
                            </button>
                        @empty
                            <p class="px-3 py-2 text-sm text-gray-500">Sin coincidencias para «{{ $search }}».</p>
                        @endforelse
                    </div>
                @endif
            </div>
        @endif
    </div>

    @if ($this->colaborador)
        {{-- ================= RESUMEN ================= --}}
        <div class="grid grid-cols-3 gap-4">
            @foreach ([['Entregado', $totales['entregado'], 'fa-hand-holding', 'bg-indigo-50 text-indigo-600'], ['Devuelto', $totales['devuelto'], 'fa-rotate-left', 'bg-emerald-50 text-emerald-600'], ['En su poder', $totales['pendiente'], 'fa-user-check', 'bg-amber-50 text-amber-600']] as [$titulo, $valor, $icono, $color])
                <div class="flex items-center gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm">
                    <span class="hidden h-10 w-10 shrink-0 items-center justify-center rounded-xl sm:flex {{ $color }}"><i class="fas {{ $icono }}"></i></span>
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ $titulo }}</p>
                        <p class="text-2xl font-bold tabular-nums text-gray-900">{{ number_format($valor) }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="grid grid-cols-1 gap-5 lg:grid-cols-5">
            {{-- ================= SALDO POR PRENDA ================= --}}
            <section class="h-fit rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-2">
                <h2 class="border-b border-gray-100 px-5 py-4 font-semibold text-gray-900">Saldo por prenda</h2>
                @if ($this->saldo->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-gray-400">Sin entregas registradas.</p>
                @else
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50/70 text-[11px] font-semibold uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-4 py-2 text-left">Prenda</th>
                                <th class="px-2 py-2 text-center" title="Entregado">Ent.</th>
                                <th class="px-2 py-2 text-center" title="Devuelto">Dev.</th>
                                <th class="px-4 py-2 text-center">En poder</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($this->saldo as $s)
                                <tr wire:key="saldo-{{ $s['id'] }}">
                                    <td class="px-4 py-2 text-gray-800">{{ $s['nombre'] }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums text-gray-500">{{ $s['entregado'] }}</td>
                                    <td class="px-2 py-2 text-center tabular-nums text-gray-500">{{ $s['devuelto'] }}</td>
                                    <td class="px-4 py-2 text-center">
                                        <span @class(['inline-flex min-w-[2rem] justify-center rounded-full px-2 py-0.5 text-xs font-semibold tabular-nums',
                                            'bg-amber-50 text-amber-700' => $s['pendiente'] > 0, 'bg-gray-100 text-gray-400' => $s['pendiente'] === 0])>
                                            {{ $s['pendiente'] }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            {{-- ================= MOVIMIENTOS ================= --}}
            <section class="rounded-2xl border border-gray-100 bg-white shadow-sm lg:col-span-3">
                <h2 class="border-b border-gray-100 px-5 py-4 font-semibold text-gray-900">Movimientos</h2>
                @if ($this->movimientos->isEmpty())
                    <p class="px-5 py-8 text-center text-sm text-gray-400">Este colaborador no tiene movimientos de indumentaria.</p>
                @else
                    <ol class="relative space-y-4 p-5">
                        @foreach ($this->movimientos as $m)
                            @php
                                $esEntrega = $m['tipo'] === 'entrega';
                                $doc = $m['modelo'];
                                $acta = in_array($doc->ubicacion_id, $bodegasVisibles)
                                    ? route($esEntrega ? 'admin.indumentarias.entregas.acta' : 'admin.indumentarias.devoluciones.acta', $doc)
                                    : null;
                            @endphp
                            <li wire:key="mov-{{ $m['tipo'] }}-{{ $doc->id }}" class="flex gap-3">
                                <span @class(['mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs',
                                    'bg-indigo-50 text-indigo-600' => $esEntrega, 'bg-emerald-50 text-emerald-600' => !$esEntrega])>
                                    <i class="fas {{ $esEntrega ? 'fa-arrow-up-from-bracket' : 'fa-rotate-left' }}"></i>
                                </span>
                                <div class="min-w-0 flex-1 rounded-xl border border-gray-100 p-3">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-sm font-semibold text-gray-900">
                                            {{ $esEntrega ? 'Entrega' : 'Devolución' }} #{{ $doc->id }}
                                            @if ($doc->es_historica)
                                                <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-700">Histórica</span>
                                            @endif
                                        </p>
                                        <div class="flex items-center gap-2 text-xs text-gray-500">
                                            <span>{{ \Illuminate\Support\Carbon::make($m['fecha'])?->format('d/m/Y') }} · {{ $doc->ubicacion?->nombre }}</span>
                                            @if ($acta)
                                                <a href="{{ $acta }}" title="Descargar acta" class="rounded p-1 text-gray-400 hover:bg-indigo-50 hover:text-indigo-600"><i class="fas fa-file-word"></i></a>
                                            @endif
                                        </div>
                                    </div>
                                    <ul class="mt-2 space-y-1">
                                        @foreach ($doc->detalles as $d)
                                            <li class="flex flex-wrap items-center gap-2 text-xs text-gray-700">
                                                <span class="font-semibold tabular-nums">{{ $esEntrega ? '+' : '−' }}{{ $d->cantidad }}</span>
                                                <span>{{ $d->indumentaria?->nombre ?? 'Prenda eliminada' }}</span>
                                                @if ($d->indumentaria?->talla)
                                                    <span class="rounded border border-gray-200 px-1 text-[10px] font-semibold text-gray-600">{{ $d->indumentaria->talla }}</span>
                                                @endif
                                                @if ($esEntrega)
                                                    <span class="text-[10px] text-gray-400">{{ $d->tipo_inventario === 'nuevo' ? 'nuevo' : 'usado' }}</span>
                                                @else
                                                    @if ($d->cantidad_reutilizable)<span class="text-[10px] text-emerald-600">{{ $d->cantidad_reutilizable }} reutilizable</span>@endif
                                                    @if ($d->cantidad_baja)<span class="text-[10px] text-rose-600">{{ $d->cantidad_baja }} baja</span>@endif
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                    @if ($doc->observacion && !$doc->es_historica)
                                        <p class="mt-2 text-xs italic text-gray-500">“{{ $doc->observacion }}”</p>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>
    @endif
</div>
