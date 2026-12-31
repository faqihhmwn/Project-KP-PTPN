@extends('layouts.admin-lte.app')
@section('title', 'Rekapitulasi Obat Bulanan')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Rekapitulasi Obat Bulanan</h2>
        <a href="{{ route('obat.dashboard') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali ke Farmasi
        </a>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <!-- Controls -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <!-- Filter Bulan/Tahun -->
                <div class="col-md-6">
                    <form method="GET" class="d-flex gap-2" id="filterForm">
                        <select name="bulan" class="form-select" id="bulanSelect">
                            @foreach (App\Support\NamaBulan::SEMUA as $nomor => $nama)
                                <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                            @endforeach
                        </select>
                        <select name="tahun" class="form-select" id="tahunSelect">
                            @php
                                $currentYear = 2025;
                                $endYear = $currentYear + 10;
                            @endphp
                            @for ($year = $currentYear; $year <= $endYear; $year++)
                                <option value="{{ $year }}" {{ $tahun == $year ? 'selected' : '' }}>
                                    {{ $year }}
                                </option>
                            @endfor
                        </select>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-filter"></i> Filter
                        </button>
                    </form>
                </div>
            </div>
            
            <!-- Search Box -->
            <div class="row mt-3">
                <div class="col-md-12">
                    <div class="input-group">
                        <input type="text" id="searchInput" class="form-control" placeholder="Cari obat berdasarkan nama atau jenis...">
                        <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" aria-label="Hapus pencarian">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @include('obat.partials.tabel-rekapitulasi')

    <div class="d-flex justify-content-end align-items-center gap-2 mt-3">

    {{-- Alert jika data sudah divalidasi --}}
    @if ($isValidated)
        <div class="alert alert-warning w-100">
            <i class="fas fa-lock"></i> Data {{ App\Support\NamaBulan::periode($bulan, $tahun) }} sudah divalidasi dan tidak dapat dimodifikasi.
        </div>
    @endif

    {{-- Tombol Export Excel (selalu aktif) --}}
    <button class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#exportModal">
        <i class="fas fa-file-excel"></i> Export Excel
    </button>

    {{-- Tombol Tambah Stok (disabled jika sudah divalidasi) --}}
    <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#modalTambahStok"
        {{ $isValidated ? 'disabled' : '' }}>
        <i class="fas fa-plus"></i> Tambah Stok Obat
    </button>

    {{-- Tombol Simpan Rekapitulasi (disabled jika sudah divalidasi) --}}
    <button id="simpanRekapBtn" class="btn btn-primary ms-2" {{ $isValidated ? 'disabled' : '' }}>
        <i class="fas fa-save"></i> Simpan Rekapitulasi
    </button>
</div>

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="exportModalLabel">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('obat.export') }}" method="GET" id="exportForm" target="_blank">
                    <div class="modal-body">
                        @php
                            $awalPeriode = \Carbon\Carbon::createFromDate((int) $tahun, (int) $bulan, 1);
                        @endphp
                        <input type="hidden" name="start_date" value="{{ $awalPeriode->copy()->startOfMonth()->format('Y-m-d') }}">
                        <input type="hidden" name="end_date" value="{{ $awalPeriode->copy()->endOfMonth()->format('Y-m-d') }}">
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-info-circle"></i>
                            <strong>Catatan:</strong>
                            <ul class="mb-0 mt-2">
                                <li>File akan didownload dalam format Excel (.xlsx)</li>
                                <li>Data akan ditampilkan dalam bentuk rekap perbulan</li>
                            </ul>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="fas fa-download"></i> Download Excel
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    @include('obat.partials.skrip-rekapitulasi', [
        'urlSimpan' => route('obat.rekapitulasi-obat.input-harian'),
        'urlPenerimaan' => route('obat.penerimaan.store'),
        'unitId' => null,
        'terkunci' => $isValidated,
        'simpanOtomatis' => false,
    ])
@endsection
