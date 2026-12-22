<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Calendario de auditorías'],
]">
    <div x-data="calendarioAuditorias(@js($eventos), @js($estados))" class="space-y-6">

        {{-- Encabezado --}}
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h1 class="flex items-center gap-2 text-xl font-semibold text-gray-900">
                    <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                        <i class="fas fa-calendar-days"></i>
                    </span>
                    Calendario de auditorías
                </h1>
                <p class="mt-1 text-sm text-gray-500">Procesos de auditoría interna por fecha. Pulsa uno para ver su detalle.</p>
            </div>
            <a href="{{ route('admin.auditorias.index') }}"
                class="inline-flex items-center justify-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
                <i class="fas fa-clipboard-check"></i> Ver auditorías
            </a>
        </div>

        <section class="rounded-2xl border border-gray-100 bg-white shadow-sm">
            {{-- Filtros: los estados son también la leyenda de colores --}}
            <div class="flex flex-col gap-3 border-b border-gray-100 p-4 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtrar por estado">
                    <template x-for="(cfg, clave) in estados" :key="clave">
                        <button type="button" x-on:click="estado = estado === clave ? '' : clave" :aria-pressed="estado === clave"
                            class="inline-flex items-center gap-1.5 rounded-full border px-3 py-1.5 text-xs font-medium transition"
                            :style="estado === clave
                                ? `background:${cfg.fondo};color:${cfg.texto};border-color:${cfg.acento}`
                                : 'background:#fff;color:#4b5563;border-color:#e5e7eb'">
                            <span class="h-2 w-2 rounded-full" :style="`background:${cfg.acento}`"></span>
                            <span x-text="cfg.label"></span>
                            <span class="tabular-nums" x-text="contar(clave)"></span>
                        </button>
                    </template>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <select x-model="auditor" aria-label="Filtrar por auditor"
                        class="rounded-xl border-gray-200 py-1.5 text-sm focus:border-indigo-500 focus:ring-indigo-500">
                        <option value="">Todos los auditores</option>
                        @foreach ($auditores as $id => $nombre)
                            <option value="{{ $id }}">{{ $nombre }}</option>
                        @endforeach
                    </select>
                    @if ($eventos->contains('extendedProps.mio', true))
                        <label class="inline-flex cursor-pointer items-center gap-2 rounded-xl px-2 py-1.5 text-sm text-gray-600">
                            <input type="checkbox" x-model="soloMios" class="rounded border-gray-300 text-indigo-600 focus:ring-indigo-500">
                            Solo los míos
                        </label>
                    @endif
                    <button type="button" x-show="hayFiltros" x-cloak x-on:click="limpiar()"
                        class="rounded-xl px-2 py-1.5 text-sm text-gray-500 hover:bg-gray-100">
                        <i class="fas fa-xmark"></i> Limpiar
                    </button>
                </div>
            </div>

            {{-- Avisos: sin datos, o nada en las fechas visibles --}}
            <div x-show="aviso" x-cloak role="status"
                class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-indigo-50/60 px-4 py-3 text-sm text-indigo-700">
                <span><i class="fas fa-circle-info mr-1"></i> <span x-text="aviso"></span></span>
                <button type="button" x-show="cercano" x-on:click="irAlCercano()" class="font-medium hover:underline"
                    x-text="cercano ? `Ir a la auditoría ${cercano.extendedProps.anio} (${cercano.extendedProps.periodo})` : ''"></button>
            </div>

            <div class="p-3 sm:p-5">
                <div x-ref="calendario" class="calendario-auditorias"></div>
            </div>
        </section>

        {{-- Detalle del proceso --}}
        <div x-show="abierto" x-cloak x-transition.opacity x-on:keydown.escape.window="abierto = false" x-on:click.self="abierto = false"
            class="fixed inset-0 z-50 flex items-center justify-center bg-gray-900/50 p-4">
            <div x-trap.noscroll="abierto" role="dialog" aria-modal="true" aria-labelledby="detalle-titulo"
                class="flex w-full max-w-lg flex-col overflow-hidden rounded-2xl bg-white shadow-xl" style="max-height: 90vh">
                <div class="flex items-start justify-between gap-4 border-b border-gray-100 p-5">
                    <div class="min-w-0">
                        <p class="text-xs text-gray-500">Auditoría interna <span x-text="detalle.anio"></span></p>
                        <h2 id="detalle-titulo" class="text-lg font-semibold text-gray-900" x-text="detalle.area"></h2>
                        <div class="mt-2 flex flex-wrap gap-2 text-xs font-medium">
                            <span class="rounded-full px-2 py-0.5" :style="`background:${estados[detalle.estado]?.fondo};color:${estados[detalle.estado]?.texto}`"
                                x-text="estados[detalle.estado]?.label ?? detalle.estado"></span>
                            <span class="rounded-full px-2 py-0.5" :class="detalle.tieneInforme ? 'bg-emerald-50 text-emerald-700' : 'bg-gray-100 text-gray-600'"
                                x-text="detalle.tieneInforme ? 'Informe emitido' : 'Sin informe'"></span>
                        </div>
                    </div>
                    <button type="button" x-on:click="abierto = false" aria-label="Cerrar"
                        class="rounded-lg p-1.5 text-gray-400 transition hover:bg-gray-100 hover:text-gray-600"><i class="fas fa-xmark"></i></button>
                </div>

                <div class="space-y-4 overflow-y-auto p-5 text-sm">
                    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs text-gray-500">Auditor</dt>
                            <dd class="font-medium text-gray-900" x-text="detalle.auditor"></dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Responsable del área</dt>
                            <dd class="font-medium text-gray-900" x-text="detalle.responsable"></dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gray-500">Período</dt>
                            <dd class="font-medium text-gray-900" x-text="detalle.periodo"></dd>
                        </div>
                    </dl>
                    <div>
                        <p class="mb-1 text-xs text-gray-500">Requisitos ISO (<span x-text="detalle.normas?.length ?? 0"></span>)</p>
                        <ul class="space-y-1">
                            <template x-for="norma in detalle.normas ?? []" :key="norma.codigo">
                                <li class="text-gray-600"><b class="text-gray-900" x-text="norma.codigo"></b> <span x-text="norma.descripcion"></span></li>
                            </template>
                        </ul>
                    </div>
                </div>

                <div x-show="detalle.urlAuditoria || detalle.urlProceso" class="flex flex-wrap justify-end gap-2 border-t border-gray-100 bg-gray-50 px-5 py-3">
                    <a x-show="detalle.urlAuditoria" :href="detalle.urlAuditoria"
                        class="rounded-xl px-4 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100">Ver auditoría</a>
                    <a x-show="detalle.urlProceso" :href="detalle.urlProceso"
                        class="rounded-xl bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700"
                        x-text="detalle.tieneInforme ? 'Ver informe' : 'Ver proceso'"></a>
                </div>
            </div>
        </div>
    </div>

    @push('css')
        <style>
            .calendario-auditorias {
                --fc-border-color: #f3f4f6;
                --fc-today-bg-color: #eef2ff;
                --fc-button-bg-color: #fff;
                --fc-button-border-color: #e5e7eb;
                --fc-button-text-color: #374151;
                --fc-button-hover-bg-color: #f9fafb;
                --fc-button-hover-border-color: #d1d5db;
                --fc-button-active-bg-color: #4f46e5;
                --fc-button-active-border-color: #4f46e5;
                --fc-list-event-hover-bg-color: #f9fafb;
                font-size: .875rem;
            }
            .calendario-auditorias .fc-toolbar-title { font-size: 1.125rem; font-weight: 600; color: #111827; }
            .calendario-auditorias .fc-toolbar-title::first-letter,
            .calendario-auditorias .fc-multimonth-title::first-letter { text-transform: uppercase; }
            .calendario-auditorias .fc-button { font-size: .8125rem; box-shadow: none !important; }
            .calendario-auditorias .fc-button-active { color: #fff !important; }
            .calendario-auditorias .fc-button:focus-visible,
            .calendario-auditorias .fc-event:focus-visible { outline: 2px solid #4f46e5; outline-offset: 1px; }
            .calendario-auditorias .fc-event { cursor: pointer; }
            .calendario-auditorias .fc-daygrid-event { border-width: 0 0 0 3px; border-radius: .375rem; padding: 1px 5px; font-weight: 500; }
            .calendario-auditorias .fc-list-event-title small { color: #6b7280; }
            @media (max-width: 640px) {
                .calendario-auditorias .fc-toolbar { flex-direction: column; gap: .75rem; }
            }
        </style>
    @endpush

    @push('js')
        <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/core@6.1.19/locales/es.global.min.js"></script>
        <script>
            function calendarioAuditorias(eventos, estados) {
                // Fuera del objeto devuelto: Alpine no debe envolver a FullCalendar en un proxy.
                let calendario = null;

                return {
                    estados,
                    estado: '',
                    auditor: '',
                    soloMios: false,
                    abierto: false,
                    detalle: {},
                    aviso: '',
                    cercano: null,

                    get hayFiltros() {
                        return Boolean(this.estado || this.auditor || this.soloMios);
                    },

                    /** Eventos según auditor y "solo los míos"; el estado se aplica aparte para poder contarlo. */
                    base() {
                        return eventos.filter(({ extendedProps: p }) =>
                            (!this.auditor || p.auditorId === this.auditor) && (!this.soloMios || p.mio));
                    },
                    filtrados() {
                        return this.base().filter(e => !this.estado || e.extendedProps.estado === this.estado);
                    },
                    contar(estado) {
                        return this.base().filter(e => e.extendedProps.estado === estado).length;
                    },
                    limpiar() {
                        this.estado = '';
                        this.auditor = '';
                        this.soloMios = false;
                    },

                    hoy() {
                        const d = new Date();
                        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
                    },
                    /** El próximo o en curso; si no hay, el más reciente. */
                    masCercano(lista) {
                        const hoy = this.hoy();
                        return lista.find(e => e.end > hoy) ?? lista.at(-1) ?? null;
                    },
                    irAlCercano() {
                        if (this.cercano) calendario.gotoDate(this.cercano.start);
                    },
                    /** Si no hay nada en las fechas visibles, lo dice y ofrece ir a la auditoría más cercana. */
                    revisarVista() {
                        const lista = this.filtrados();
                        const { activeStart, activeEnd } = calendario.view;
                        const iso = f => FullCalendar.formatDate(f, { year: 'numeric', month: '2-digit', day: '2-digit', locale: 'sv' });
                        const visible = lista.some(e => e.start < iso(activeEnd) && e.end > iso(activeStart));

                        this.cercano = visible ? null : this.masCercano(lista);
                        this.aviso = visible ? ''
                            : lista.length ? 'No hay procesos en estas fechas.'
                            : eventos.length ? 'Ningún proceso coincide con los filtros.'
                            : 'Aún no hay procesos de auditoría programados.';
                    },

                    init() {
                        if (!window.FullCalendar) {
                            this.aviso = 'No se pudo cargar el calendario. Revisa tu conexión y recarga la página.';
                            return;
                        }

                        const movil = window.matchMedia('(max-width: 767px)').matches;

                        calendario = new FullCalendar.Calendar(this.$refs.calendario, {
                            locale: 'es',
                            initialView: movil ? 'listMonth' : 'dayGridMonth',
                            initialDate: this.masCercano(eventos)?.start,
                            headerToolbar: movil
                                ? { left: 'prev,next', center: 'title', right: 'dayGridMonth,listMonth' }
                                : { left: 'prev,next today', center: 'title', right: 'multiMonthYear,dayGridMonth,listMonth' },
                            buttonText: { today: 'Hoy', month: 'Mes', year: 'Año', list: 'Lista' },
                            viewHint: 'Vista: $0',
                            height: 'auto',
                            dayMaxEvents: 4,
                            events: (info, ok) => ok(this.filtrados()),
                            datesSet: () => this.revisarVista(),
                            eventContent: ({ event, view }) => {
                                if (!view.type.startsWith('list')) return { domNodes: [document.createTextNode(event.title)] };
                                const extra = document.createElement('small');
                                extra.textContent = ` · ${event.extendedProps.auditor}`;
                                return { domNodes: [document.createTextNode(event.title), extra] };
                            },
                            eventDidMount: ({ el, event }) => {
                                el.title = `${event.title}\nAuditor: ${event.extendedProps.auditor}\n${event.extendedProps.periodo}`;
                            },
                            eventClick: ({ event, jsEvent }) => {
                                jsEvent.preventDefault();
                                this.detalle = event.extendedProps;
                                this.abierto = true;
                            },
                        });
                        calendario.render();

                        // La barra lateral cambia el ancho sin disparar un resize de la ventana.
                        new ResizeObserver(() => calendario.updateSize()).observe(this.$refs.calendario.parentElement);

                        ['estado', 'auditor', 'soloMios'].forEach(filtro => this.$watch(filtro, () => {
                            calendario.refetchEvents();
                            this.revisarVista();
                        }));
                    },
                };
            }
        </script>
    @endpush
</x-admin-layout>
