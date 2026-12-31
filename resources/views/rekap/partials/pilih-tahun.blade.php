{{-- Pemilih tahun di atas setiap halaman rekap. Variabel: $rute, $ajakan --}}
<div class="card">
    <div class="card-body">
        <form method="GET" action="{{ route($rute) }}" class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="tahun" class="form-label">Tahun</label>
                <select name="tahun" id="tahun" class="form-select" @disabled($selectedTahun) required>
                    <option value="">-- Pilih Tahun --</option>
                    @foreach ($tahun as $t)
                        <option value="{{ $t }}" @selected($selectedTahun == $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-sm-auto d-grid">
                @if ($selectedTahun)
                    <a href="{{ route($rute) }}" class="btn btn-secondary">Pilih Tahun Lain</a>
                @else
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan</button>
                @endif
            </div>
        </form>
        @unless ($selectedTahun)
            <div class="alert alert-info mt-3 mb-0">{{ $ajakan }}</div>
        @endunless
    </div>
</div>
