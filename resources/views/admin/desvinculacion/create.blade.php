<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Desvinculaciones', 'url' => route('admin.desvinculacion.index')],
    ['name' => 'Nueva solicitud'],
]">

    @include('admin.partials.swal-listener')

    @livewire('crear-desvinculacion')

</x-admin-layout>
