@extends('layouts.admin-lte.app')
@section('title', 'Rekapitulasi Obat Bulanan')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Rekapitulasi Obat Bulanan</h1>
            <p class="sk-sub">Isi jumlah obat keluar per tanggal, lalu tekan Simpan Rekapitulasi.</p>
        </div>
        <div class="sk-aksi">
            <a href="{{ route('obat.dashboard') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke Farmasi
            </a>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    @if ($isValidated)
        <div class="sk-banner sk-terkunci">
            <strong>Periode {{ App\Support\NamaBulan::periode($bulan, $tahun) }} terkunci.</strong>
            Datanya sudah divalidasi dan tidak dapat dimodifikasi.
        </div>
    @endif

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-3 align-items-end" id="filterForm">
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label" for="bulanSelect">Bulan</label>
                    <select name="bulan" class="form-select" id="bulanSelect">
                        @foreach (App\Support\NamaBulan::SEMUA as $nomor => $nama)
                            <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-4 col-lg-3">
                    <label class="form-label" for="tahunSelect">Tahun</label>
                    <select name="tahun" class="form-select" id="tahunSelect">
                        @for ($year = 2025; $year <= 2035; $year++)
                            <option value="{{ $year }}" @selected($tahun == $year)>{{ $year }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-12 col-md-auto d-grid">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan</button>
                </div>
            </form>
        </div>

        <div class="card-header">
            <div class="flex-grow-1" style="max-width: 26rem">
                <div class="input-group">
                    <input type="text" id="searchInput" class="form-control" placeholder="Cari nama atau jenis obat..." aria-label="Cari nama atau jenis obat">
                    <button class="btn btn-outline-secondary" type="button" id="clearSearchBtn" aria-label="Hapus pencarian">
                        <i class="bi bi-x-lg"></i>
                    </button>
                </div>
            </div>
            <div class="sk-aksi sk-aksi-penuh">
                <button type="button" class="btn btn-outline-success" data-bs-toggle="modal" data-bs-target="#exportModal">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>
                <button type="button" class="btn btn-secondary" data-bs-toggle="modal" data-bs-target="#modalTambahStok" @disabled($isValidated)>
                    <i class="bi bi-plus-lg"></i> Tambah Stok
                </button>
                <button type="button" id="simpanRekapBtn" class="btn btn-primary" @disabled($isValidated)>
                    <i class="bi bi-save"></i> Simpan Rekapitulasi
                </button>
            </div>
        </div>

        @include('obat.partials.tabel-rekapitulasi')
    </div>

    <!-- Export Modal -->
    <div class="modal fade" id="exportModal" tabindex="-1" aria-labelledby="exportModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable">
            <div class="modal-content">
                <form action="{{ route('obat.export') }}" method="GET" id="exportForm" target="_blank">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exportModalLabel">Export Excel</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        @php
                            $awalPeriode = \Carbon\Carbon::createFromDate((int) $tahun, (int) $bulan, 1);
                        @endphp
                        <input type="hidden" name="start_date" value="{{ $awalPeriode->copy()->startOfMonth()->format('Y-m-d') }}">
                        <input type="hidden" name="end_date" value="{{ $awalPeriode->copy()->endOfMonth()->format('Y-m-d') }}">
                        <p>Rekapitulasi yang diunduh: <strong>{{ App\Support\NamaBulan::periode($bulan, $tahun) }}</strong>.</p>
                        <div class="alert alert-info mb-0">
                            Berkas diunduh dalam format Excel (.xlsx), satu lembar rekap per bulan.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-download"></i> Download Excel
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
