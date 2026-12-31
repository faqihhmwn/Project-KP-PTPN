{{-- Pesan hasil aksi, sama untuk semua halaman --}}
@foreach (['success' => 'success', 'error' => 'danger'] as $jenis => $warna)
    @if (session($jenis))
        <div class="alert alert-{{ $warna }} alert-dismissible fade show" role="alert">
            {{ session($jenis) }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
@endforeach

@if ($errors->any())
    @php $daftarPesan = array_unique($errors->all()); @endphp
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        @if (count($daftarPesan) > 1)
            <strong>Periksa kembali isian berikut:</strong>
            <ul class="mb-0 mt-1 ps-3">
                @foreach ($daftarPesan as $pesan)
                    <li>{{ $pesan }}</li>
                @endforeach
            </ul>
        @else
            {{ reset($daftarPesan) }}
        @endif
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
