<x-admin-layout :breadcrumbs="[
    ['name' => 'Home', 'url' => route('admin.dashboard')],
    ['name' => 'Cuadrillas'],
]">

    @livewire('cuadrilla-index')

    @include('admin.partials.swal-listener')

    @push('js')
        <script>
            // Delegado: sigue funcionando después de que Livewire re-renderice la tabla.
            document.addEventListener('submit', (e) => {
                const form = e.target.closest('form.formularioEliminar');
                if (!form || form.dataset.confirmado) return;

                e.preventDefault();
                const nombre = document.createElement('b');
                nombre.textContent = form.dataset.nombre; // escapa el texto
                Swal.fire({
                    icon: 'warning',
                    title: '¿Eliminar cuadrilla?',
                    html: `Se eliminará ${nombre.outerHTML} de forma permanente.<br>
                           <span style="font-size:13px;color:#6b7280">Si tiene historial, se recomienda dejarla “En revisión”.</span>`,
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    confirmButtonText: 'Sí, eliminar',
                    cancelButtonText: 'Cancelar',
                    reverseButtons: true,
                }).then((r) => {
                    if (r.isConfirmed) {
                        form.dataset.confirmado = '1';
                        form.submit();
                    }
                });
            });
        </script>
    @endpush
</x-admin-layout>
