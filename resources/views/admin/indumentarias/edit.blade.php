<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Indumentaria', 'url' => route('admin.indumentarias.index')],
    ['name' => $indumentaria->nombre],
]">

    @include('admin.indumentarias.partials.form')

</x-admin-layout>
