<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Auditorías', 'url' => route('admin.auditorias.index')],
    ['name' => 'Auditoría ' . $auditoria->anio, 'url' => route('admin.auditorias.show', $auditoria)],
    ['name' => $proceso->area?->nombre ?? 'Proceso'],
]">
    @php($estilos = ['violet' => 'bg-violet-50 text-violet-700', 'amber' => 'bg-amber-50 text-amber-700', 'emerald' => 'bg-emerald-50 text-emerald-700', 'gray' => 'bg-gray-100 text-gray-600'])

    <x-slot name="action">
        <a href="{{ route('admin.auditorias.show', $auditoria) }}"
            class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
            <i class="fas fa-arrow-left text-xs"></i> Volver a la auditoría
        </a>
    </x-slot>

    <div class="space-y-6">
        {{-- Cabecera del proceso --}}
        <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-gray-400">Informe de auditoría · {{ $auditoria->anio }}</p>
                    <h1 class="text-2xl font-bold tracking-tight text-gray-900">{{ $proceso->area?->nombre ?? 'Proceso' }}</h1>
                </div>
                <span class="inline-flex w-fit items-center rounded-full px-2.5 py-1 text-xs font-medium {{ $estilos[$auditoria->estado_color] ?? $estilos['gray'] }}">
                    Auditoría {{ mb_strtolower($auditoria->estado_label) }}
                </span>
            </div>

            <dl class="mt-5 grid grid-cols-1 gap-4 text-sm sm:grid-cols-3">
                <div class="rounded-xl bg-gray-50 p-3">
                    <dt class="text-xs text-gray-500"><i class="fas fa-user-check mr-1"></i>Auditor</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $proceso->auditor?->name ?? '—' }}</dd>
                </div>
                <div class="rounded-xl bg-gray-50 p-3">
                    <dt class="text-xs text-gray-500"><i class="fas fa-user-tie mr-1"></i>Responsable del área</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $proceso->responsable?->name ?? 'No asignado' }}</dd>
                </div>
                <div class="rounded-xl bg-gray-50 p-3">
                    <dt class="text-xs text-gray-500"><i class="fas fa-calendar-days mr-1"></i>Período</dt>
                    <dd class="mt-0.5 font-medium text-gray-900">{{ $auditoria->periodo }}</dd>
                </div>
            </dl>

            @if ($proceso->normas->isNotEmpty())
                <div class="mt-4" x-data="{ todo: false }">
                    <p class="mb-1.5 text-xs font-medium text-gray-500">Requisitos ISO a evaluar ({{ $proceso->normas->count() }})</p>
                    <div class="flex flex-wrap gap-1.5">
                        @foreach ($proceso->normas as $norma)
                            <span @if ($loop->index >= 12) x-show="todo" x-cloak @endif
                                class="rounded-md bg-indigo-50 px-2 py-0.5 text-xs text-indigo-700" title="{{ $norma->descripcion }}">
                                <b>{{ $norma->codigo }}</b> {{ \Illuminate\Support\Str::limit($norma->descripcion, 40) }}
                            </span>
                        @endforeach
                        @if ($proceso->normas->count() > 12)
                            <button type="button" x-on:click="todo = !todo" class="text-xs font-medium text-indigo-600 hover:underline"
                                x-text="todo ? 'ver menos' : @js('+' . ($proceso->normas->count() - 12) . ' más')"></button>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <livewire:admin.auditorias.informes-manager :proceso="$proceso" />
    </div>
</x-admin-layout>
