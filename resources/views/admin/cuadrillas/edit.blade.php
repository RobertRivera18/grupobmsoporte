<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Cuadrillas', 'url' => route('admin.cuadrillas.index')],
    ['name' => $cuadrilla->cua_nombre],
]">

    @livewire('admin.cuadrillas.cuadrilla-form', ['cuadrilla' => $cuadrilla])

</x-admin-layout>
