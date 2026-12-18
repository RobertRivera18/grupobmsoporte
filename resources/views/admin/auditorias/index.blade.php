<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Auditorías'],
]">
    @can('create', \App\Models\Auditoria::class)
        <x-slot name="action">
            <a href="{{ route('admin.auditorias.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                <i class="fas fa-plus"></i> Nueva auditoría
            </a>
        </x-slot>
    @endcan

    <div class="mb-6">
        <h1 class="flex items-center gap-2 text-xl font-semibold text-gray-900">
            <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600">
                <i class="fas fa-clipboard-check"></i>
            </span>
            Auditorías internas
        </h1>
        <p class="mt-1 text-sm text-gray-500">Planificación por período, procesos auditados por área e informes de hallazgos (ISO 9001).</p>
    </div>

    @livewire('auditorias-index')
</x-admin-layout>
