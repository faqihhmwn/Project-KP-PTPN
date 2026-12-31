@extends('layouts.admin-lte.app')
@section('title', 'Rekapitulasi Obat Bulanan')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Rekapitulasi Obat Bulanan</h2>
        <a href="{{ route('admin.obat.dashboard') }}" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali ke Farmasi
        </a>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <!-- Controls -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <!-- Filter Bulan/Tahun -->
                <div class="col-md-7">
                    <form method="GET" class="d-flex gap-2 align-items-center" id="filterForm">
    <select name="unit_id" class="form-select" required>
        <option value="">-- Pilih Unit --</option>
        @foreach ($units as $unitItem)
            <option value="{{ $unitItem->id }}" {{ $unitId == $unitItem->id ? 'selected' : '' }}>
                {{ $unitItem->nama }}
            </option>
        @endforeach
    </select>

    <select name="bulan" class="form-select">
        @foreach (App\Support\NamaBulan::SEMUA as $nomor => $nama)
            <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
        @endforeach
    </select>

    <select name="tahun" class="form-select">
        @for ($year = 2025; $year <= 2035; $year++)
            <option value="{{ $year }}" {{ $tahun == $year ? 'selected' : '' }}>{{ $year }}</option>
        @endfor
    </select>

    <button type="submit" class="btn btn-primary">
        <i class="fas fa-filter"></i> Filter
    </button>
</form>
@if (!$unitId)
    <div class="alert alert-warning mt-3">
        <strong>Silakan pilih unit terlebih dahulu untuk menampilkan data rekapitulasi.</strong>
    </div>
@endif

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

<div class="d-flex justify-content-between align-items-center gap-3 mt-4">
    {{-- KIRI: Validasi dan status --}}
    <div class="d-flex align-items-center gap-3">
            @if ($isValidated)
                <div class="alert alert-success mb-0 py-2 px-3 fs-6">
                    <i class="fas fa-lock me-1"></i>
                    <strong>Data {{ App\Support\NamaBulan::periode($bulan, $tahun) }} telah divalidasi.</strong>
                </div>

                <form action="{{ route('admin.obat.rekapitulasi-obat.batalkan-validasi-global') }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan validasi {{ App\Support\NamaBulan::periode($bulan, $tahun) }}?')">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button class="btn btn-warning ms-2">
                        <i class="fas fa-unlock"></i> Batalkan Validasi
                    </button>
                </form>
            @else
                <form action="{{ route('admin.obat.rekapitulasi-obat.validasi-global') }}" method="POST" onsubmit="return confirm('Validasi data {{ App\Support\NamaBulan::periode($bulan, $tahun) }}?')">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button class="btn btn-danger ms-2">
                        <i class="fas fa-lock"></i> Validasi Rekapitulasi
                    </button>
                </form>
            @endif
    </div>

    {{-- KANAN: Tombol Export, Tambah Stok, Simpan --}}
    <div class="d-flex align-items-center gap-2">
        <button class="btn btn-outline-success" id="btnExport" @disabled(! $unitId) data-bs-toggle="modal" data-bs-target="#exportModal">
            <i class="fas fa-file-excel"></i> Export Excel
        </button>
        <button type="button" class="btn btn-secondary" id="btnTambahStok" @disabled(! $unitId || $isValidated) data-bs-toggle="modal" data-bs-target="#modalTambahStok">
            <i class="fas fa-plus"></i> Tambah Stok Obat
        </button>
        <button id="simpanRekapBtn" class="btn btn-primary ms-2" @disabled(! $unitId || $isValidated)>
            <i class="fas fa-save"></i> Simpan Rekapitulasi
        </button>
    </div>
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
                <form action="{{ route('admin.obat.export') }}" method="GET" id="exportForm" target="_blank">
                    <input type="hidden" name="unit_id" value="{{ $unitId }}">
                    <div class="modal-body">
                        <div class="row">
                            <div class="col-md-6">
                                <label for="start_date" class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                    value="{{ \Carbon\Carbon::create($tahun, $bulan)->startOfMonth()->format('Y-m-d') }}"
                                    required>
                            </div>
                            <div class="col-md-6">
                                <label for="end_date" class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                    value="{{ \Carbon\Carbon::create($tahun, $bulan)->endOfMonth()->format('Y-m-d') }}"
                                    required>
                            </div>
                        </div>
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

    <script>
        // Validasi export modal
        document.getElementById('start_date').addEventListener('change', function() {
            const startDate = new Date(this.value);
            const endDateInput = document.getElementById('end_date');
            const endDate = new Date(endDateInput.value);

            if (endDate < startDate) {
                endDateInput.value = this.value;
            }

            // Set minimum date untuk end date
            endDateInput.min = this.value;

            // Set maksimum 3 bulan dari start date
            const maxDate = new Date(startDate);
            maxDate.setMonth(maxDate.getMonth() + 3);
            endDateInput.max = maxDate.toISOString().split('T')[0];
        });

        document.getElementById('end_date').addEventListener('change', function() {
            const endDate = new Date(this.value);
            const startDate = new Date(document.getElementById('start_date').value);

            // Check if range is more than 3 months
            const diffTime = Math.abs(endDate - startDate);
            const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
            const diffMonths = diffDays / 30;

            if (diffMonths > 3) {
                alert('Range tanggal maksimal 3 bulan!');
                const maxDate = new Date(startDate);
                maxDate.setMonth(maxDate.getMonth() + 3);
                this.value = maxDate.toISOString().split('T')[0];
            }
        });
    </script>

    @include('obat.partials.skrip-rekapitulasi', [
        'urlSimpan' => route('admin.obat.rekapitulasi-obat.input-harian'),
        'urlPenerimaan' => route('admin.obat.penerimaan.store'),
        'unitId' => $unitId,
        'terkunci' => $isValidated || ! $unitId,
        'simpanOtomatis' => true,
    ])
@endsection
