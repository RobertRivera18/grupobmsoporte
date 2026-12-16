<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Desvinculaciones', 'url' => route('admin.desvinculacion.index')],
    ['name' => 'Solicitud #' . $solicitud->id],
]">

    @include('admin.partials.swal-listener')

    @livewire('show-desvinculacion', ['solicitud' => $solicitud])

</x-admin-layout>
