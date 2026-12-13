<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Cuadrillas', 'url' => route('admin.cuadrillas.index')],
    ['name' => 'Nueva'],
]">

    @livewire('admin.cuadrillas.cuadrilla-form')

</x-admin-layout>
