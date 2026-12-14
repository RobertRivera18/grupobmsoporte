<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Equipos', 'url' => route('admin.equipos.index')],
    ['name' => 'Asignación Cuadrillas-Equipos'],
]">

    @livewire('equipos-cuadrillas')

    @include('admin.partials.swal-listener')

</x-admin-layout>
