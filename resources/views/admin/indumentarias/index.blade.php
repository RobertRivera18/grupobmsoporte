<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria'],
]">

    @include('admin.indumentarias.partials.nav')

    @livewire('admin.indumentaria-index')

</x-admin-layout>
