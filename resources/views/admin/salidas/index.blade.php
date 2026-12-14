<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Salida de equipos'],
]">

    @livewire('salidas-index')

</x-admin-layout>
