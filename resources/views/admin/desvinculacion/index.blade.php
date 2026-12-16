<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Desvinculaciones'],
]">

    @livewire('desvinculacion-index')

</x-admin-layout>
