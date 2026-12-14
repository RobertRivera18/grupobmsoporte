<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Salida de equipos', 'url' => route('admin.salidas.index')],
    ['name' => 'Nueva solicitud'],
]">

    @livewire('salida-equipos')

</x-admin-layout>
