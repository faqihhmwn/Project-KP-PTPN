{{-- Menampilkan titik ribuan saat mengetik; titiknya dibuang lagi sebelum form dikirim --}}
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.rupiah-input').forEach(input => {
            input.addEventListener('input', function () {
                // Minus ikut terbuang: nominal negatif juga ditolak server
                this.value = this.value.replace(/\D/g, '').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            });
        });

        document.querySelectorAll('form').forEach(form => {
            form.addEventListener('submit', function () {
                form.querySelectorAll('.rupiah-input').forEach(input => {
                    input.value = input.value.replace(/\./g, '');
                });
            });
        });
    });
</script>
@endpush
