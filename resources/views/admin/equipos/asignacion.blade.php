<x-admin-layout :breadcrumbs="[
    [
        'name' => 'Home',
        'url' => route('admin.dashboard'),
    ],
    [
        'name' => 'Equipos',
        'url' => route('admin.equipos.index'),
    ],
    [
        'name' => 'Asignación Usuarios-Equipos',
    ],
]">

    @include('admin.partials.swal-listener')

    @livewire('usuarios-equipos')

</x-admin-layout>
