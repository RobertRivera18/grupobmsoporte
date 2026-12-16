<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Desvinculaciones', 'url' => route('admin.desvinculacion.index')],
    ['name' => 'Solicitud #' . $solicitud->id, 'url' => route('admin.desvinculacion.show', $solicitud)],
    ['name' => 'Sistemas'],
]">

    @include('admin.partials.swal-listener')

    @livewire('editar-desvinculacion', ['solicitudId' => $solicitud->id])

</x-admin-layout>
