{{--
    Líneas de prendas de un movimiento (usa el componente Alpine movimientoIndumentaria).
    Parámetros: $conTipo (nuevo/usado), $conStock (muestra disponible), $conReutilizable (devoluciones)
--}}
@php
    $conTipo = $conTipo ?? false;
    $conStock = $conStock ?? false;
    $conReutilizable = $conReutilizable ?? false;
    $lineasConError = collect($errors->keys())
        ->map(fn ($k) => preg_match('/^items\.(\d+)\./', $k, $m) ? (int) $m[1] : null)
        ->filter(fn ($v) => $v !== null)->unique()->values();
@endphp

<div x-data="{ conError: @js($lineasConError) }">
    <div class="mb-2 flex items-center justify-between">
        <span class="text-sm font-medium text-gray-700">Prendas <span class="text-rose-500">*</span></span>
        @if ($conStock)
            <span x-show="!ubicacion" class="text-xs text-amber-600"><i class="fas fa-circle-info"></i> Elige la bodega para ver el stock disponible.</span>
        @endif
    </div>

    <div class="mb-1 hidden grid-cols-12 gap-2 px-3 text-[11px] font-semibold uppercase tracking-wide text-gray-400 md:grid">
        <span class="{{ $conTipo || $conReutilizable ? 'col-span-6' : 'col-span-9' }}">Prenda</span>
        @if ($conTipo)<span class="col-span-3">Inventario</span>@endif
        <span class="col-span-2">Cantidad</span>
        @if ($conReutilizable)<span class="col-span-3">Reutilizables</span>@endif
    </div>

    <div class="space-y-2">
        <template x-for="(item, index) in items" :key="item.key">
            <div class="rounded-xl border p-3 transition"
                :class="excede(item) || conError.includes(index) ? 'border-rose-300 bg-rose-50/40' : 'border-gray-200 bg-gray-50/40'">
                <div class="grid grid-cols-12 items-start gap-2">
                    {{-- Prenda --}}
                    <div class="col-span-12 {{ $conTipo || $conReutilizable ? 'md:col-span-6' : 'md:col-span-9' }}">
                        <select :name="`items[${index}][id]`" x-init="iniciarSelector($el, item)" aria-label="Prenda"></select>
                        @if ($conStock)
                            <p x-show="item.id && ubicacion" class="mt-1 text-xs"
                                :class="excede(item) ? 'font-medium text-rose-600' : 'text-gray-500'">
                                Disponible<span x-text="conTipo ? ' (' + item.tipo + ')' : ''"></span>:
                                <span class="font-semibold tabular-nums" x-text="disponible(item)"></span>
                                <template x-if="excede(item)"><span> · se piden <span x-text="solicitado(item)"></span></span></template>
                            </p>
                        @endif
                        @if ($conReutilizable)
                            <p x-show="item.id && empleadoCargado && pendientes[item.id] === undefined" class="mt-1 text-xs text-amber-700">
                                <i class="fas fa-clock-rotate-left"></i> Sin entrega registrada: se guardará como devolución histórica.
                            </p>
                            <p x-show="item.id && (pendientes[item.id] ?? 0) > 0" class="mt-1 text-xs"
                                :class="excede(item) ? 'font-medium text-rose-600' : 'text-gray-500'">
                                En poder del colaborador: <span class="font-semibold tabular-nums" x-text="pendientes[item.id]"></span>
                            </p>
                        @endif
                        <p x-show="duplicada(item)" class="mt-1 text-xs text-amber-600"><i class="fas fa-clone"></i> Prenda repetida: las cantidades se sumarán.</p>
                    </div>

                    {{-- Nuevo / usado --}}
                    @if ($conTipo)
                        <div class="col-span-6 md:col-span-3">
                            <input type="hidden" :name="`items[${index}][tipo]`" :value="item.tipo">
                            <div class="grid grid-cols-2 rounded-lg border border-gray-200 bg-white p-0.5 text-xs font-medium" role="radiogroup" aria-label="Tipo de inventario">
                                <button type="button" x-on:click="item.tipo = 'nuevo'" role="radio" :aria-checked="item.tipo === 'nuevo'"
                                    :class="item.tipo === 'nuevo' ? 'bg-sky-600 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'"
                                    class="rounded-md px-2 py-1.5 transition">Nuevo</button>
                                <button type="button" x-on:click="item.tipo = 'usado'" role="radio" :aria-checked="item.tipo === 'usado'"
                                    :class="item.tipo === 'usado' ? 'bg-amber-500 text-white shadow-sm' : 'text-gray-600 hover:bg-gray-50'"
                                    class="rounded-md px-2 py-1.5 transition">Usado</button>
                            </div>
                        </div>
                    @endif

                    {{-- Cantidad --}}
                    <div class="{{ $conTipo ? 'col-span-4 md:col-span-2' : ($conReutilizable ? 'col-span-4 md:col-span-2' : 'col-span-10 md:col-span-2') }}">
                        <input type="number" min="1" step="1" inputmode="numeric" :name="`items[${index}][cantidad]`"
                            x-model.number="item.cantidad" aria-label="Cantidad" placeholder="Cant."
                            class="w-full rounded-lg border-gray-300 text-sm tabular-nums shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    </div>

                    {{-- Reutilizable (devoluciones): la baja se calcula --}}
                    @if ($conReutilizable)
                        <div class="col-span-6 md:col-span-3">
                            <div class="flex items-center gap-2">
                                <input type="number" min="0" step="1" inputmode="numeric" :name="`items[${index}][reutilizable]`"
                                    x-model.number="item.reutilizable" :max="item.cantidad" aria-label="Reutilizables"
                                    x-init="if (item.reutilizable === null) item.reutilizable = item.cantidad"
                                    x-effect="if (item.reutilizable > item.cantidad) item.reutilizable = item.cantidad"
                                    class="w-full rounded-lg border-gray-300 text-sm tabular-nums shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                                <span class="shrink-0 rounded-md bg-rose-50 px-2 py-1 text-xs font-semibold tabular-nums text-rose-700" title="Baja (no reutilizable)">
                                    Baja <span x-text="Math.max(0, (parseInt(item.cantidad) || 0) - (parseInt(item.reutilizable) || 0))"></span>
                                </span>
                            </div>
                        </div>
                    @endif

                    <div class="col-span-2 flex justify-end md:col-span-1">
                        <button type="button" x-on:click="quitar(index)" title="Quitar línea"
                            class="rounded-lg p-2 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600">
                            <i class="fas fa-trash text-xs"></i>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    @if ($conReutilizable)
        <p class="mt-2 text-xs text-gray-500">
            <i class="fas fa-circle-info"></i> <b>Reutilizables</b> vuelven al stock <b>usado</b> de la bodega; el resto se da de <b>baja</b>.
        </p>
    @endif

    <button type="button" x-on:click="agregar()"
        class="mt-3 inline-flex items-center gap-2 rounded-lg border border-dashed border-indigo-300 px-3 py-2 text-sm font-medium text-indigo-600 transition hover:bg-indigo-50">
        <i class="fas fa-plus text-xs"></i> Agregar prenda
    </button>
</div>
