<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Reportes Recargas', 'url' => route('admin.reportes.index')],
    ['name' => 'Crear Reporte Recargas Mensual'],
]">

    @livewire('create-report-recargas')

    @include('admin.partials.swal-listener')
</x-admin-layout>
