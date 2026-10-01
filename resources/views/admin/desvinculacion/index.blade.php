<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Solicitudes Desvinculación', 'url' => route('admin.desvinculacion.index')],
    ['name' => 'Listado'],
]">
    <x-slot name="action">
        <a href="{{ route('admin.desvinculacion.create') }}"
            class="inline-flex items-center gap-2 text-white bg-indigo-600 hover:bg-indigo-700 focus:ring-4 focus:ring-indigo-100 font-medium rounded-xl text-sm px-4 py-2.5 shadow-sm shadow-indigo-200 transition-all duration-200">
            <i class="fas fa-plus text-xs"></i>
            <span>Nueva Solicitud</span>
        </a>
    </x-slot>

    @livewire('desvinculacion-index')
</x-admin-layout>