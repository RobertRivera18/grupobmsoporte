<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Áreas', 'url' => route('admin.areas.index')],
    ['name' => $area->nombre, 'url' => route('admin.areas.show', $area)],
    ['name' => 'Editar'],
]">
    <div class="mx-auto max-w-2xl">
        <div class="mb-6 flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-amber-50 text-amber-600"><i class="fas fa-pen"></i></span>
            <div>
                <h1 class="text-xl font-bold tracking-tight text-slate-900">Editar área</h1>
                <p class="text-sm text-slate-500">{{ $area->nombre }}</p>
            </div>
        </div>

        @include('admin.areas._form')
    </div>
</x-admin-layout>
