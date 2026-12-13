<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Equipos', 'url' => route('admin.equipos.index')],
    ['name' => 'Asignación Cuadrillas-Equipos'],
]">

    @livewire('equipos-cuadrillas')

    @include('admin.partials.swal-listener')

    @push('js')
        <script>
            // Confirmación con motivo de salida/desasignación (se guarda en el historial).
            // Devuelve el motivo (puede ser '') o null si se cancela.
            window.pedirMotivo = async (titulo, texto) => {
                const r = await Swal.fire({
                    icon: 'warning',
                    title: titulo,
                    text: texto,
                    input: 'text',
                    inputLabel: 'Motivo (opcional)',
                    inputPlaceholder: 'Desasignación manual',
                    inputAttributes: { maxlength: 255 },
                    showCancelButton: true,
                    confirmButtonText: 'Confirmar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#dc2626',
                    reverseButtons: true,
                });
                return r.isConfirmed ? (r.value || '') : null;
            };
        </script>
    @endpush
</x-admin-layout>
