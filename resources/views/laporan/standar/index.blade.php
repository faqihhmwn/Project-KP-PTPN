@extends('layouts.admin-lte.app')

@section('title', "Laporan {$jenis->judul()}")

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Laporan {{ $jenis->judul() }} (Unit {{ $unit->nama }})</h1>
            <p class="sk-sub">Isi jumlah per bulan. Data yang sudah tersimpan diubah lewat tombol Edit di tabel.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card">
        <div class="card-header"><h2 class="sk-kartu-judul">Input Laporan Bulanan</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ $jenis->route('store') }}">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-12 col-lg-3">
                        <label class="form-label" for="unit_tampil">Unit</label>
                        <input type="text" id="unit_tampil" class="form-control" value="{{ $unit->nama }}" disabled>
                    </div>
                    @include('laporan.standar.pilihan-periode')
                </div>

                <fieldset id="input-form-content">
                    <div id="data-exists-alert" class="alert alert-warning" style="display: none;">Data untuk periode ini sudah ada. Gunakan tombol Edit di tabel untuk mengubahnya.</div>
                    <div id="approval-status-alert" class="alert sk-terkunci" style="display: none;">Data untuk periode ini sudah disetujui dan tidak dapat diubah.</div>
                    @include('laporan.standar.isian-jumlah')
                    <div class="sk-aksi-form sk-aksi-penuh">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Data</button>
                    </div>
                </fieldset>
            </form>
        </div>
    </div>

    @include('laporan.standar.data-tersimpan')
@endsection

@push('scripts')
<script>
    // Form dikunci bila periodenya sudah terisi atau sudah disetujui
    document.addEventListener('DOMContentLoaded', function () {
        const bulan = document.getElementById('bulan_input');
        const tahun = document.getElementById('tahun_input');
        const formContent = document.getElementById('input-form-content');
        const statusAlert = document.getElementById('approval-status-alert');
        const existsAlert = document.getElementById('data-exists-alert');
        const approvals = @json($approvals);
        const periodeTerisi = @json($periodeTerisi);
        const unitId = @json($unit->id);

        function periksaPeriode() {
            const kunci = `${unitId}-${bulan.value}-${tahun.value}`;
            const disetujui = kunci in approvals;
            const terisi = kunci in periodeTerisi;

            formContent.disabled = disetujui || terisi;
            statusAlert.style.display = disetujui ? 'block' : 'none';
            existsAlert.style.display = terisi && !disetujui ? 'block' : 'none';
        }

        bulan.addEventListener('change', periksaPeriode);
        tahun.addEventListener('change', periksaPeriode);
        periksaPeriode();
    });
</script>
@endpush
