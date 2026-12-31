@extends('layouts.admin-lte.app')
@section('title', 'Rekapitulasi Obat Bulanan')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Rekapitulasi Obat Bulanan</h1>
            <p class="sk-sub">Perubahan jumlah tersimpan otomatis setelah Anda pindah sel. Statusnya muncul di tepi layar.</p>
        </div>
        <div class="sk-aksi">
            <a href="{{ route('admin.obat.dashboard') }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke Farmasi
            </a>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    {{-- Validasi berlaku untuk satu periode di semua unit --}}
    <div class="card">
        <div class="card-header border-bottom-0">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <h2 class="sk-kartu-judul">Status periode {{ App\Support\NamaBulan::periode($bulan, $tahun) }}</h2>
                @if ($isValidated)
                    <span class="sk-lencana sk-lencana-kunci"><i class="bi bi-lock-fill"></i> Terkunci, sudah divalidasi</span>
                @else
                    <span class="sk-lencana sk-lencana-tunggu"><i class="bi bi-unlock-fill"></i> Terbuka, belum divalidasi</span>
                @endif
            </div>
            <div class="sk-aksi sk-aksi-penuh">
                @if ($isValidated)
                    <form action="{{ route('admin.obat.rekapitulasi-obat.batalkan-validasi-global') }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan validasi {{ App\Support\NamaBulan::periode($bulan, $tahun) }}?')">
                        @csrf
                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button class="btn btn-outline-danger"><i class="bi bi-unlock-fill"></i> Batalkan Validasi</button>
                    </form>
                @else
                    <form action="{{ route('admin.obat.rekapitulasi-obat.validasi-global') }}" method="POST" onsubmit="return confirm('Validasi data {{ App\Support\NamaBulan::periode($bulan, $tahun) }}?')">
                        @csrf
                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                        <button class="btn btn-outline-primary"><i class="bi bi-lock-fill"></i> Validasi Rekapitulasi</button>
                    </form>
                @endif
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" class="row g-3 align-items-end" id="filterForm">
                <div class="col-12 col-md-4">
                    <label class="form-label" for="unitSelect">Unit</label>
                    <select name="unit_id" class="form-select" id="unitSelect" required>
                        <option value="">-- Pilih Unit --</option>
                        @foreach ($units as $unitItem)
                            <option value="{{ $unitItem->id }}" @selected($unitId == $unitItem->id)>{{ $unitItem->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md">
                    <label class="form-label" for="bulanSelect">Bulan</label>
                    <select name="bulan" class="form-select" id="bulanSelect">
                        @foreach (App\Support\NamaBulan::SEMUA as $nomor => $nama)
                            <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md">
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
            @if (! $unitId)
                <div class="alert alert-info mt-3 mb-0">Silakan pilih unit terlebih dahulu untuk menampilkan data rekapitulasi.</div>
            @endif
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
                <button type="button" class="btn btn-outline-success" id="btnExport" @disabled(! $unitId) data-bs-toggle="modal" data-bs-target="#exportModal">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>
                <button type="button" class="btn btn-secondary" id="btnTambahStok" @disabled(! $unitId || $isValidated) data-bs-toggle="modal" data-bs-target="#modalTambahStok">
                    <i class="bi bi-plus-lg"></i> Tambah Stok
                </button>
                <button type="button" id="simpanRekapBtn" class="btn btn-primary" @disabled(! $unitId || $isValidated)>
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
                <form action="{{ route('admin.obat.export') }}" method="GET" id="exportForm" target="_blank">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exportModalLabel">Export Excel</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <input type="hidden" name="unit_id" value="{{ $unitId }}">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12 col-sm-6">
                                <label for="start_date" class="form-label">Tanggal Mulai</label>
                                <input type="date" class="form-control" id="start_date" name="start_date"
                                    value="{{ \Carbon\Carbon::create($tahun, $bulan)->startOfMonth()->format('Y-m-d') }}"
                                    required>
                            </div>
                            <div class="col-12 col-sm-6">
                                <label for="end_date" class="form-label">Tanggal Selesai</label>
                                <input type="date" class="form-control" id="end_date" name="end_date"
                                    value="{{ \Carbon\Carbon::create($tahun, $bulan)->endOfMonth()->format('Y-m-d') }}"
                                    required>
                            </div>
                        </div>
                        <div class="alert alert-info mb-0 mt-3">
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
