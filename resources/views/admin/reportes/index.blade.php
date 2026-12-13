<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Reportes Recargas Mensuales'],
]">

    @role('Admin')
        <x-slot name="action">
            <a href="{{ route('admin.reportes.create') }}"
                class="inline-flex items-center gap-2 text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-300 font-medium rounded-lg text-sm px-4 py-2.5 mb-2 shadow-sm">
                <i class="fas fa-plus text-xs"></i> Nuevo reporte
            </a>
        </x-slot>
    @endrole

    @livewire('report-recargas')

    @include('admin.partials.swal-listener')
</x-admin-layout>
