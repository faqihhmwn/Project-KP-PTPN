{{-- Filter dan tabel; dipakai halaman unit dan admin --}}
@use('App\Support\NamaBulan')

<hr class="my-5">
<h5 class="fw-bold">Data Tersimpan</h5>

<div class="card mb-3">
    <div class="card-body">
        <p class="fw-bold">Filter Data Laporan</p>
        <form id="filter-form" method="GET" action="{{ $jenis->route('index') }}" class="row g-3 align-items-end">
            @if ($adalahAdmin)
                <div class="col-md-3">
                    <label for="filter_unit">Filter Unit</label>
                    <select name="unit_id" id="filter_unit" class="form-select">
                        <option value="">Semua Unit</option>
                        @foreach ($units as $pilihan)
                            <option value="{{ $pilihan->id }}" @selected($unitId == $pilihan->id)>{{ $pilihan->nama }}</option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="col-md-3">
                    <label>Unit</label>
                    <input type="text" class="form-control" value="{{ $unit->nama }}" disabled>
                </div>
            @endif
            <div class="col-md-3">
                <label for="filter_bulan">Filter Bulan</label>
                <select name="bulan" id="filter_bulan" class="form-select">
                    <option value="">Semua Bulan</option>
                    @foreach (NamaBulan::SEMUA as $nomor => $nama)
                        <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter_tahun">Filter Tahun</label>
                <select name="tahun" id="filter_tahun" class="form-select">
                    <option value="">Semua Tahun</option>
                    @for ($t = date('Y'); $t >= 2020; $t--)
                        <option value="{{ $t }}" @selected($tahun == $t)>{{ $t }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-3">
                <label for="filter_subkategori">Filter Subkategori</label>
                <select name="subkategori_id" id="filter_subkategori" class="form-select">
                    <option value="">Semua Subkategori</option>
                    @foreach ($subkategori as $sub)
                        <option value="{{ $sub->id }}" @selected($subkategoriId == $sub->id)>{{ $sub->nama }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-12 mt-3"><button type="submit" class="btn btn-primary w-100">Tampilkan</button></div>
        </form>
    </div>
</div>

{{-- Diisi ulang lewat AJAX saat filter dikirim atau pindah halaman --}}
<div id="data-content-container">
    @include('laporan.standar.tabel')
</div>

@push('scripts')
<script>
    $(function () {
        function muatTabel(url) {
            $.ajax({
                url: url,
                success: function (html) {
                    $('#data-content-container').html(html);
                    window.history.pushState({ path: url }, '', url);
                },
                error: function () {
                    alert('Gagal memuat data. Silakan coba lagi.');
                }
            });
        }

        $(document).on('click', '#data-content-container .pagination a', function (event) {
            event.preventDefault();
            muatTabel($(this).attr('href'));
        });

        $('#filter-form').on('submit', function (event) {
            event.preventDefault();
            muatTabel($(this).attr('action') + '?' + $(this).serialize());
        });
    });
</script>
@endpush
