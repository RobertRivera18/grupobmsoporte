<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Auditorías', 'url' => route('admin.auditorias.index')],
    ['name' => $auditoria->anio, 'url' => route('admin.auditorias.show', $auditoria)],
    ['name' => 'Editar'],
]">
    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <span class="mb-2 inline-flex items-center rounded-full bg-amber-50 px-3 py-1 text-xs font-medium text-amber-700">Auditoría interna · ISO 9001</span>
            <h1 class="text-2xl font-bold tracking-tight text-gray-900">Editar auditoría {{ $auditoria->anio }}</h1>
            <p class="mt-1 text-sm text-gray-500">Modifica el período de la auditoría. Los procesos asignados se conservan.</p>
        </div>
        @include('admin.auditorias.partials.form')
    </div>
</x-admin-layout>
