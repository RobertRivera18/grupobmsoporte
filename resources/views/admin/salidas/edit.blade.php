<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Salida de equipos', 'url' => route('admin.salidas.index')],
    ['name' => 'Solicitud #' . $salidaequipo->id],
]">

    @include('admin.partials.swal-listener')

    @livewire('show-salida-equipos', ['salidaequipo' => $salidaequipo])

</x-admin-layout>
