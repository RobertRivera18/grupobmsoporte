<x-admin-layout :breadcrumbs="[
    ['name' => 'Home',       'url' => route('admin.dashboard')],
    ['name' => 'Calendario', 'url' => route('admin.calendar.index')],
]">

    {{-- Leyenda de colores --}}
    <div class="flex flex-wrap items-center gap-3 sm:gap-4 mb-4">
        <span class="flex items-center gap-2 text-xs sm:text-sm">
            <span class="inline-block w-3 h-3 rounded-full shrink-0" style="background:#4f46e5"></span> Pendiente
        </span>
        <span class="flex items-center gap-2 text-xs sm:text-sm">
            <span class="inline-block w-3 h-3 rounded-full shrink-0" style="background:#f59e0b"></span> En curso
        </span>
        <span class="flex items-center gap-2 text-xs sm:text-sm">
            <span class="inline-block w-3 h-3 rounded-full shrink-0" style="background:#10b981"></span> Finalizada
        </span>
    </div>

    <div x-data="calendarData()" class="bg-white p-3 sm:p-6 rounded-xl shadow-sm border border-gray-100">

        {{-- Calendario --}}
        <div x-ref="calendar" class="fc-responsive"></div>

        {{-- Modal --}}
        <div
            x-show="modalAbierto"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm"
            @click.self="modalAbierto = false"
            style="display: none;"
        >
            <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-5 sm:p-6 relative max-h-[90vh] overflow-y-auto">

                <button
                    @click="modalAbierto = false"
                    class="absolute top-3 right-4 text-gray-400 hover:text-gray-600 text-2xl font-bold leading-none p-1"
                >&times;</button>

                <h2 class="text-base sm:text-lg font-semibold text-gray-800 mb-4 pr-6">Detalle del proceso</h2>

                <ul class="space-y-3 text-xs sm:text-sm text-gray-700 divide-y divide-gray-100">
                    <li class="pt-1 flex flex-col sm:flex-row justify-between gap-1">
                        <span class="font-medium text-gray-500">Área:</span>
                        <span class="font-semibold text-gray-900" x-text="evento.area"></span>
                    </li>
                    <li class="pt-2 flex flex-col sm:flex-row justify-between gap-1">
                        <span class="font-medium text-gray-500">Auditor:</span>
                        <span class="font-semibold text-gray-900" x-text="evento.auditor"></span>
                    </li>
                    <li class="pt-2 flex flex-col sm:flex-row justify-between gap-1">
                        <span class="font-medium text-gray-500">Auditoría:</span>
                        <span class="font-semibold text-gray-900" x-text="evento.auditoria"></span>
                    </li>
                    <li class="pt-2 flex flex-col sm:flex-row justify-between gap-1">
                        <span class="font-medium text-gray-500">Normas:</span>
                        <span class="font-semibold text-gray-900" x-text="evento.normas"></span>
                    </li>
                    <li class="pt-2 flex flex-col sm:flex-row justify-between gap-1">
                        <span class="font-medium text-gray-500">Fecha inicio:</span>
                        <span class="font-semibold text-gray-900" x-text="evento.fecha_inicio"></span>
                    </li>
                    <li class="pt-2 flex flex-col sm:flex-row justify-between gap-1">
                        <span class="font-medium text-gray-500">Fecha fin:</span>
                        <span class="font-semibold text-gray-900" x-text="evento.fecha_fin"></span>
                    </li>
                    <li class="pt-2 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-1">
                        <span class="font-medium text-gray-500">Estado:</span>
                        <span
                            class="inline-block px-2.5 py-0.5 rounded-full text-white text-xs font-medium"
                            :style="estadoColor(evento.estado)"
                            x-text="evento.estado?.replace('_', ' ')"
                        ></span>
                    </li>
                </ul>

            </div>
        </div>

    </div>

    @push('css')
        <style>
            /* Ajustes responsivos para FullCalendar */
            @media (max-width: 640px) {
                .fc .fc-toolbar {
                    flex-direction: column;
                    gap: 0.75rem;
                }
                .fc .fc-toolbar-title {
                    font-size: 1.125rem !important;
                }
                .fc .fc-button {
                    padding: 0.25rem 0.5rem !important;
                    font-size: 0.75rem !important;
                }
            }
        </style>
    @endpush

    @push('js')
        <script src='https://cdn.jsdelivr.net/npm/fullcalendar@6.1.19/index.global.min.js'></script>
        <script>
            const eventos = @json($eventos);

            function calendarData() {
                return {
                    modalAbierto: false,
                    evento: {},

                    estadoColor(estado) {
                        const colores = {
                            pendiente:  'background:#4f46e5',
                            en_curso:   'background:#f59e0b',
                            finalizada: 'background:#10b981',
                        };
                        return colores[estado] ?? 'background:#6b7280';
                    },

                    init() {
                        const self = this;
                        const calendarEl = this.$refs.calendar;
                        const esMovil = window.innerWidth < 768;

                        const calendar = new FullCalendar.Calendar(calendarEl, {
                            headerToolbar: esMovil 
                                ? { left: 'prev,next', center: 'title', right: 'dayGridMonth,listWeek' }
                                : { left: 'prev,next today', center: 'title', right: 'dayGridMonth,timeGridWeek,timeGridDay,listWeek' },
                            locale: 'es',
                            initialView: esMovil ? 'listWeek' : 'dayGridMonth',
                            events: eventos,
                            height: 'auto',

                            eventDidMount(info) {
                                const props = info.event.extendedProps;
                                info.el.title =
                                    `Área: ${props.area}\n` +
                                    `Auditor: ${props.auditor}\n` +
                                    `Normas: ${props.normas}`;
                            },

                            eventClick(info) {
                                info.jsEvent.preventDefault();
                                self.evento = info.event.extendedProps;
                                self.modalAbierto = true;
                            },
                        });

                        calendar.render();
                    }
                }
            }
        </script>
    @endpush

</x-admin-layout>