<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Áreas'],
]">

    @can('create', App\Models\Area::class)
        <x-slot name="action">
            <a href="{{ route('admin.areas.create') }}"
                class="inline-flex items-center gap-2 rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-300">
                <i class="fas fa-plus text-xs"></i> Nueva área
            </a>
        </x-slot>
    @endcan

    <div class="mb-6">
        <h1 class="text-xl font-bold tracking-tight text-slate-900 sm:text-2xl">Áreas y departamentos</h1>
        <p class="text-sm text-slate-500">Responsables, indicadores y cumplimiento anual de cada área.</p>
    </div>

    @livewire('index-areas')

</x-admin-layout>
