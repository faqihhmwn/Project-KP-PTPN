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
    <div class="alert alert-danger alert-dismissible fade show" role="alert">
        <ul class="mb-0">
            @foreach (array_unique($errors->all()) as $pesan)
                <li>{{ $pesan }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
@endif
