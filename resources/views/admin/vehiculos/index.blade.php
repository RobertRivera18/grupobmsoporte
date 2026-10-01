<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Listado de Vehiculo', 'url' => route('admin.vehiculos.index')],
]">
    <div class="container mx-auto px-4 py-6">
        @livewire('vehiculo-index')
    </div>
</x-admin-layout>