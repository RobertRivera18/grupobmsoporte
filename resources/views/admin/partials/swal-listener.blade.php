@push('js')
    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('swal', (data) => {
                const payload = Array.isArray(data) ? data[0] : data;
                Swal.fire(payload);
            });
        });
    </script>
@endpush
