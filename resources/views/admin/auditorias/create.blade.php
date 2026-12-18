<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Auditorías', 'url' => route('admin.auditorias.index')],
    ['name' => 'Nueva auditoría'],
]">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <span class="mb-2 inline-flex items-center rounded-full bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-600">Auditoría interna · ISO 9001</span>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Planificar auditoría</h1>
            <p class="mt-1 text-sm text-gray-500">Define el período. En el siguiente paso asignarás las áreas, auditores y requisitos ISO.</p>
        </div>
        @include('admin.auditorias.partials.form')
    </div>
</x-admin-layout>
