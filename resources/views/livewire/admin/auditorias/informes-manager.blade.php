<div class="space-y-5"
    x-on:toast.window="Swal.fire({ toast: true, position: 'top-end', icon: $event.detail.icon, title: $event.detail.title, timer: 3500, timerProgressBar: true, showConfirmButton: false })"
    x-on:hallazgo-agregado.window="$nextTick(() => document.getElementById('hallazgo-' + $event.detail.uid)?.scrollIntoView({ behavior: 'smooth', block: 'center' }))">

    @php($editable = $this->editable)
    @php($informe = $this->informe)
    @php($tipos = \App\Models\InformeNoConformidad::TIPOS)
    @php($colorTipo = [
        'rose'    => ['chip' => 'bg-rose-50 text-rose-700 ring-rose-200',       'borde' => 'border-l-rose-400',    'activo' => 'bg-rose-600 text-white ring-rose-600'],
        'amber'   => ['chip' => 'bg-amber-50 text-amber-700 ring-amber-200',    'borde' => 'border-l-amber-400',   'activo' => 'bg-amber-500 text-white ring-amber-500'],
        'emerald' => ['chip' => 'bg-emerald-50 text-emerald-700 ring-emerald-200', 'borde' => 'border-l-emerald-400', 'activo' => 'bg-emerald-600 text-white ring-emerald-600'],
    ])

    {{-- Barra de estado del informe --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-gray-100 bg-white p-4 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <span @class([
                'inline-flex h-10 w-10 items-center justify-center rounded-xl',
                'bg-emerald-50 text-emerald-600' => $informe,
                'bg-amber-50 text-amber-600' => !$informe,
            ])>
                <i class="fas {{ $informe ? 'fa-file-circle-check' : 'fa-file-pen' }}"></i>
            </span>
            <div>
                <p class="text-sm font-semibold text-gray-900">{{ $informe ? 'Informe registrado' : 'Informe pendiente' }}</p>
                <p class="text-xs text-gray-500">
                    @if ($informe)
                        Última actualización {{ $informe->updated_at->diffForHumans() }} ({{ $informe->updated_at->format('d/m/Y H:i') }})
                    @else
                        Completa el resumen, la descripción y los hallazgos y guarda.
                    @endif
                    <span wire:dirty class="ml-1 font-medium text-amber-600">· Cambios sin guardar</span>
                </p>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @unless ($editable)
                <span class="inline-flex items-center gap-1 rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
                    <i class="fas fa-lock text-[10px]"></i> Solo lectura
                </span>
            @endunless
            @if ($informe)
                <a href="{{ route('admin.auditorias.procesos.informe', [$this->proceso->auditoria_id, $this->proceso]) }}"
                    class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-medium text-gray-700 transition hover:bg-gray-50"
                    title="Descarga la última versión guardada">
                    <i class="fas fa-file-word text-blue-600"></i> Descargar Word
                </a>
            @endif
            @if ($editable)
                <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                    class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-60">
                    <i wire:loading.remove wire:target="guardar" class="fas fa-floppy-disk"></i>
                    <i wire:loading wire:target="guardar" class="fas fa-circle-notch fa-spin"></i>
                    {{ $informe ? 'Guardar cambios' : 'Guardar informe' }}
                </button>
            @endif
        </div>
    </div>

    @if ($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">
            <i class="fas fa-circle-exclamation mr-1"></i> Revisa los campos marcados antes de guardar ({{ $errors->count() }} error(es)).
        </div>
    @endif

    {{-- Contenido general --}}
    <div class="space-y-5 rounded-2xl border border-gray-100 bg-white p-5 shadow-sm">
        <div>
            <label for="resumen" class="mb-1 block text-sm font-medium text-gray-700">Resumen</label>
            <input id="resumen" type="text" wire:model="resumen" maxlength="500" @disabled(!$editable)
                placeholder="Conclusión breve de la auditoría del proceso"
                @class(['w-full rounded-xl text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50', 'border-rose-300' => $errors->has('resumen'), 'border-gray-300' => !$errors->has('resumen')])>
            @error('resumen') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="mb-1 block text-sm font-medium text-gray-700">Descripción general</span>
            <div wire:ignore
                x-data="{
                    init() {
                        const quill = new Quill(this.$refs.editor, {
                            theme: 'snow',
                            readOnly: {{ $editable ? 'false' : 'true' }},
                            placeholder: 'Describa el desarrollo de la auditoría, alcance, metodología, fortalezas…',
                            modules: { toolbar: {{ $editable ? "[['bold', 'italic', 'underline'], [{ header: [2, 3, false] }], [{ list: 'ordered' }, { list: 'bullet' }], ['clean']]" : 'false' }} },
                        });
                        quill.root.innerHTML = $wire.descripcion || '';
                        // Se sincroniza sin petición al servidor; viaja con la siguiente acción (guardar).
                        quill.on('text-change', () => $wire.$set('descripcion', quill.getText().trim() ? quill.root.innerHTML : '', false));
                    },
                }"
                class="overflow-hidden rounded-xl border {{ $editable ? 'border-gray-300' : 'border-gray-200' }} [&_.ql-container]:min-h-[12rem] [&_.ql-container]:border-0 [&_.ql-container]:text-sm [&_.ql-toolbar]:border-0 [&_.ql-toolbar]:border-b [&_.ql-toolbar]:border-gray-200 [&_.ql-toolbar]:bg-gray-50">
                <div x-ref="editor"></div>
            </div>
            @error('descripcion') <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
        </div>
    </div>

    {{-- Hallazgos --}}
    <div class="rounded-2xl border border-gray-100 bg-white shadow-sm">
        <div class="flex flex-col gap-3 border-b border-gray-100 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h3 class="font-semibold text-gray-900">Hallazgos</h3>
                <div class="mt-1 flex flex-wrap gap-2 text-xs">
                    @foreach ($tipos as $clave => $cfg)
                        <span class="inline-flex items-center gap-1 rounded-full px-2 py-0.5 font-medium ring-1 {{ $colorTipo[$cfg['color']]['chip'] }}">
                            {{ $this->conteo[$clave] ?? 0 }} {{ $cfg['label'] }}
                        </span>
                    @endforeach
                </div>
            </div>
            @if ($editable)
                <div class="flex flex-wrap gap-2">
                    @foreach ($tipos as $clave => $cfg)
                        <button type="button" wire:click="agregarHallazgo('{{ $clave }}')"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-1.5 text-xs font-semibold ring-1 transition hover:brightness-95 {{ $colorTipo[$cfg['color']]['chip'] }}">
                            <i class="fas fa-plus text-[10px]"></i> {{ $clave }}
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="space-y-3 p-4">
            @forelse ($hallazgos as $i => $h)
                @php($cfg = $tipos[$h['tipo']] ?? $tipos['NC'])
                @php($c = $colorTipo[$cfg['color']])
                @php($conError = $errors->has("hallazgos.$i.*"))
                <div id="hallazgo-{{ $h['uid'] }}" wire:key="hallazgo-{{ $h['uid'] }}"
                    x-data="{ open: {{ ($conError || blank($h['descripcion'])) ? 'true' : 'false' }} }"
                    @class(['overflow-hidden rounded-xl border border-l-4 bg-white', $c['borde'], 'border-rose-300' => $conError, 'border-gray-200' => !$conError])>
                    <div class="flex cursor-pointer items-center gap-3 px-4 py-3 hover:bg-gray-50" x-on:click="open = !open">
                        <span class="text-xs font-semibold tabular-nums text-gray-400">#{{ $i + 1 }}</span>
                        <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1 {{ $c['chip'] }}">{{ $cfg['label'] }}</span>
                        @if ($h['norma_iso_id'] && ($req = $this->requisitos->firstWhere('id', (int) $h['norma_iso_id'])))
                            <span class="rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-semibold text-gray-600">{{ $req->codigo }}</span>
                        @endif
                        <span class="min-w-0 flex-1 truncate text-sm text-gray-700">{{ $h['descripcion'] ?: 'Sin descripción' }}</span>
                        @if ($conError)<i class="fas fa-circle-exclamation text-rose-500" title="Tiene errores"></i>@endif
                        @if ($editable)
                            <button type="button" title="Quitar hallazgo"
                                x-on:click.stop="Swal.fire({ title: '¿Quitar el hallazgo #{{ $i + 1 }}?', text: 'El cambio se aplica al guardar el informe.', icon: 'question', showCancelButton: true, confirmButtonText: 'Quitar', cancelButtonText: 'Cancelar', confirmButtonColor: '#e11d48', reverseButtons: true }).then((r) => { if (r.isConfirmed) $wire.eliminarHallazgo('{{ $h['uid'] }}') })"
                                class="rounded-lg p-1.5 text-gray-400 transition hover:bg-rose-50 hover:text-rose-600">
                                <i class="fas fa-trash text-xs"></i>
                            </button>
                        @endif
                        <i class="fas fa-chevron-down text-xs text-gray-400 transition" :class="open && 'rotate-180'"></i>
                    </div>

                    <div x-show="open" x-collapse>
                        <div class="space-y-4 border-t border-gray-100 p-4">
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                                <div>
                                    <span class="mb-1 block text-xs font-medium text-gray-600">Tipo</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($tipos as $clave => $t)
                                            <label @class([
                                                'cursor-pointer rounded-lg px-2.5 py-1.5 text-xs font-medium ring-1 transition',
                                                $colorTipo[$t['color']]['activo'] => $h['tipo'] === $clave,
                                                'bg-white text-gray-600 ring-gray-200 hover:bg-gray-50' => $h['tipo'] !== $clave,
                                                'pointer-events-none opacity-70' => !$editable,
                                            ])>
                                                <input type="radio" class="sr-only" value="{{ $clave }}" wire:model.live="hallazgos.{{ $i }}.tipo" @disabled(!$editable)>
                                                {{ $t['label'] }}
                                            </label>
                                        @endforeach
                                    </div>
                                    @error("hallazgos.$i.tipo") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="req-{{ $h['uid'] }}" class="mb-1 block text-xs font-medium text-gray-600">Requisito ISO</label>
                                    <select id="req-{{ $h['uid'] }}" wire:model.live="hallazgos.{{ $i }}.norma_iso_id" @disabled(!$editable)
                                        class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50">
                                        <option value="">Seleccione el requisito</option>
                                        @foreach ($this->requisitos as $req)
                                            <option value="{{ $req->id }}">{{ $req->codigo }} — {{ $req->descripcion }}</option>
                                        @endforeach
                                    </select>
                                    @error("hallazgos.$i.norma_iso_id") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                            <div>
                                <label for="desc-{{ $h['uid'] }}" class="mb-1 block text-xs font-medium text-gray-600">Descripción del hallazgo</label>
                                <textarea id="desc-{{ $h['uid'] }}" wire:model.blur="hallazgos.{{ $i }}.descripcion" rows="3" @disabled(!$editable)
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50"></textarea>
                                @error("hallazgos.$i.descripcion") <p class="mt-1 text-xs text-rose-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="evid-{{ $h['uid'] }}" class="mb-1 block text-xs font-medium text-gray-600">Evidencia <span class="font-normal text-gray-400">(opcional)</span></label>
                                <textarea id="evid-{{ $h['uid'] }}" wire:model="hallazgos.{{ $i }}.evidencia" rows="2" @disabled(!$editable)
                                    placeholder="Registros, documentos o entrevistas que sustentan el hallazgo"
                                    class="w-full rounded-lg border-gray-300 text-sm focus:border-indigo-500 focus:ring-indigo-500 disabled:bg-gray-50"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-dashed border-gray-200 px-6 py-10 text-center text-gray-400">
                    <i class="fas fa-magnifying-glass mb-2 text-3xl"></i>
                    <p class="text-sm">No se han registrado hallazgos.</p>
                    @if ($editable)
                        <p class="mt-1 text-xs">Usa los botones <b>NC</b>, <b>O</b> u <b>OM</b> para agregar uno. Si no hay hallazgos, puedes guardar igualmente.</p>
                    @endif
                </div>
            @endforelse
        </div>
    </div>

    {{-- Guardar fijo en móvil --}}
    @if ($editable)
        <div class="sticky bottom-0 z-20 -mx-4 border-t border-gray-200 bg-white/95 p-3 backdrop-blur sm:hidden">
            <button type="button" wire:click="guardar" wire:loading.attr="disabled" wire:target="guardar"
                class="w-full rounded-xl bg-indigo-600 py-3 text-sm font-semibold text-white shadow-sm disabled:opacity-60">
                <span wire:loading.remove wire:target="guardar">{{ $informe ? 'Guardar cambios' : 'Guardar informe' }}</span>
                <span wire:loading wire:target="guardar"><i class="fas fa-circle-notch fa-spin"></i> Guardando…</span>
            </button>
        </div>
    @endif
</div>
