<x-admin-layout :breadcrumbs="[
    [
        'name' => 'Home',
        'url' => route('admin.dashboard'),
    ],
    [
        'name' => 'Equipos',
        'url' => route('admin.equipos.index'),
    ],
    [
        'name' => 'Nuevo',
    ],
]">
    <x-slot name="action">
        <a href="{{ route('admin.equipos.index') }}"
            class="inline-flex items-center gap-2 text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-200 font-medium rounded-lg text-sm px-5 py-2.5 me-2 mb-2">
            <i class="fas fa-arrow-left"></i>
            Volver al listado
        </a>
    </x-slot>

    <form action="{{ route('admin.equipos.store') }}" method="POST" novalidate
        x-data="{
            enviando: false,
            mac: @js(old('mac', '')),
            get macLimpia() { return this.mac.replace(/[^0-9a-fA-F]/g, '') },
            get macValida() { return this.macLimpia.length === 12 },
            formatearMac() {
                const hex = this.macLimpia.toUpperCase().slice(0, 12);
                this.mac = hex.match(/.{1,2}/g)?.join(':') ?? '';
            },
        }"
        @submit="enviando = true" class="max-w-4xl mx-auto space-y-6">
        @csrf

        {{-- Encabezado --}}
        <div class="flex items-start gap-4">
            <div class="flex items-center justify-center w-12 h-12 rounded-xl bg-indigo-100 text-indigo-600 shrink-0">
                <i class="fas fa-laptop text-xl"></i>
            </div>
            <div>
                <h1 class="text-xl font-semibold text-gray-800">Registrar nuevo equipo</h1>
                <p class="text-sm text-gray-500">
                    Completa los datos del equipo. Los campos marcados con
                    <span class="text-red-500 font-semibold">*</span> son obligatorios.
                </p>
            </div>
        </div>

        @include('admin.equipos.partials.form')

        {{-- Acciones --}}
        <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pb-4">
            <a href="{{ route('admin.equipos.index') }}"
                class="inline-flex justify-center items-center px-5 py-2.5 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-4 focus:ring-gray-200">
                Cancelar
            </a>
            <button type="submit" :disabled="enviando"
                class="inline-flex justify-center items-center gap-2 px-5 py-2.5 text-sm font-semibold text-white bg-indigo-600 rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-4 focus:ring-indigo-300 disabled:opacity-60 disabled:cursor-not-allowed">
                <i class="fas" :class="enviando ? 'fa-spinner fa-spin' : 'fa-save'"></i>
                <span x-text="enviando ? 'Guardando…' : 'Crear equipo'">Crear equipo</span>
            </button>
        </div>
    </form>
</x-admin-layout>
