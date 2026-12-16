<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria', 'url' => route('admin.indumentarias.index')],
    ['name' => 'Kárdex'],
]">

    @include('admin.indumentarias.partials.nav')

    @livewire('kardex-indumentaria')

</x-admin-layout>
