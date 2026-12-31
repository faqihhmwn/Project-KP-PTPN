@extends('layouts.admin-lte.app')

@section('title', "Laporan {$jenis->judul()}")

@section('content')
<div class="container mt-4">
    <h3 class="mb-4">Laporan {{ $jenis->judul() }} (Unit {{ $unit->nama }})</h3>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card mb-4">
        <div class="card-header fw-bold">Input Laporan Bulanan</div>
        <div class="card-body">
            <form method="POST" action="{{ $jenis->route('store') }}">
                @csrf
                <div class="row mb-3">
                    <div class="col-md-3">
                        <label class="form-label">Unit</label>
                        <input type="text" class="form-control" value="{{ $unit->nama }}" disabled>
                    </div>
                    @include('laporan.standar.pilihan-periode')
                </div>

                <fieldset id="input-form-content">
                    <div id="data-exists-alert" class="alert alert-warning" style="display: none;">Data untuk periode ini sudah ada. Silahkan gunakan fitur "Edit" untuk mengubahnya.</div>
                    <div id="approval-status-alert" class="alert alert-danger" style="display: none;">Data untuk periode ini sudah disetujui dan tidak dapat diubah.</div>
                    @include('laporan.standar.isian-jumlah')
                    <button type="submit" class="btn btn-primary">Simpan Data</button>
                </fieldset>
            </form>
        </div>
    </div>

    @include('laporan.standar.data-tersimpan')
</div>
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
