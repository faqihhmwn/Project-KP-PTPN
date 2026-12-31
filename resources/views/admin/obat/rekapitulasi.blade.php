@extends('layout.app')
@section('title', 'Rekapitulasi Obat Bulanan')

@section('content')

    <style>
        .table-container {
            background-color: white;
            padding: 20px;
            border-radius: 10px;
            overflow-x: auto;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }

        table {
            width: max-content;
            min-width: 100%;
            border-collapse: collapse;
        }

        thead {
            background-color: #0077c0;
            color: white;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 8px;
            text-align: center;
            white-space: nowrap;
            font-size: 12px;
        }

        th {
            font-weight: bold;
            position: sticky;
            top: 0;
            z-index: 10;
        }

        input[type="number"],
        input[type="text"] {
            width: 60px;
            padding: 4px;
            text-align: center;
            border: 1px solid #ddd;
            border-radius: 3px;
        }

        tbody tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tbody tr:hover {
            background-color: #e3f2fd;
        }
    </style>


    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Rekapitulasi Obat Bulanan</h2>
        <a href="/admin/obat/dashboard" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali ke Farmasi
        </a>
    </div>

    @include('layout.parts.pesan')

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
        @for ($i = 1; $i <= 12; $i++)
            <option value="{{ $i }}" {{ $bulan == $i ? 'selected' : '' }}>
                {{ \Carbon\Carbon::createFromDate(null, $i, 1)->format('F') }}
            </option>
        @endfor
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




    <!-- Table Container -->
<div class="table-container">
    <div id="rekapNotif" class="alert d-none mb-3"></div>
    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Unit</th>
                <th rowspan="2">Nama Obat</th>
                <th rowspan="2">Jenis</th>
                <th rowspan="2">Harga Satuan</th>
                <th rowspan="2">Stok Awal</th>
                <th rowspan="2">Bulan</th>
                <th rowspan="2">Tahun</th>
                <th colspan="{{ $daysInMonth }}">Penggunaan Harian (Tanggal)</th>
                <th rowspan="2">Sisa Stok</th>
                <th rowspan="2">Total Biaya</th>
                <th rowspan="2">Aksi</th>
            </tr>
            <tr>
                @for ($day = 1; $day <= $daysInMonth; $day++)
                    <th>{{ $day }}</th>
                @endfor
            </tr>
            
        </thead>
        <tbody id="obatTableBody">
            @forelse($obats as $index => $obat)
                <tr data-obat-name="{{ strtolower($obat->nama_obat ?? '') }}"
                    data-obat-jenis="{{ strtolower($obat->jenis_obat ?? '') }}" data-obat-row="{{ $obat->id }}"
                    data-stok-awal="{{ $obat->stokAwal($bulan, $tahun) }}">
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $obat->unit->nama ?? 'N/A' }}</td>
                    <td>{{ $obat->nama_obat }}</td>
                    <td>{{ $obat->jenis_obat ?? '-' }}</td>
                    @php
                        $rekapPertama = \App\Models\RekapitulasiObat::where('obat_id', $obat->id)
                            ->where('unit_id', $unitId)
                            ->where('bulan', $bulan)
                            ->where('tahun', $tahun)
                            ->where('jumlah_keluar', '>', 0)
                            ->orderBy('tanggal')
                            ->first();
                        $stokAwal = $obat->stokAwal($bulan, $tahun);
                        $totalBiaya = 0;
                    @endphp
                    <td>Rp {{ number_format($obat->hargaPada($rekapPertama), 0, ',', '.') }}</td>
                    <td class="stok-awal" data-obat-id="{{ $obat->id }}">{{ $stokAwal }}</td>
                    <td>{{ \Carbon\Carbon::createFromDate(null, $bulan, 1)->format('F') }}</td>
                    <td>{{ $tahun }}</td>
                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php
                            $tanggal = \Carbon\Carbon::createFromDate($tahun, $bulan, $day)->format('Y-m-d');
                            $rekapitulasi = \App\Models\RekapitulasiObat::where('obat_id', $obat->id)
                                ->where('unit_id', $unitId)
                                ->where('tanggal', $tanggal)
                                ->first();
                            $jumlahKeluar = $rekapitulasi->jumlah_keluar ?? 0;
                            $jumlahMasuk = \App\Models\PenerimaanObat::where('obat_id', $obat->id)
                                ->where('unit_id', $unitId)
                                ->where('tanggal_masuk', $tanggal)
                                ->sum('jumlah_masuk');

                            $hargaSatuan = $obat->hargaPada($rekapitulasi);
                            $totalBiaya += $jumlahKeluar * $hargaSatuan;
                        @endphp
                        <td>
                            <div style="display: flex; flex-direction: column;">
                                <input type="number" class="daily-input" inputmode="numeric" min="0" autocomplete="off"
                                        value="{{ $jumlahKeluar }}" data-nilai-lama="{{ $jumlahKeluar }}"
                                        data-obat-id="{{ $obat->id }}" data-tanggal="{{ $tanggal }}"
                                        data-harga-satuan="{{ $hargaSatuan }}" data-jumlah-masuk="{{ $jumlahMasuk }}"
                                        @readonly($isValidated)>
                                @if ($jumlahMasuk > 0)
                                    <small class="text-success fw-bold">+{{ $jumlahMasuk }}</small>
                                @endif
                            </div>
                        </td>
                    @endfor
                    <td class="sisa-stok" id="sisa-stok-{{ $obat->id }}">
                        {{ $obat->stokSisa($bulan, $tahun) }}
                    </td>
                    <td class="total-biaya" id="total-biaya-{{ $obat->id }}">
                        <strong>Rp {{ number_format($totalBiaya, 0, ',', '.') }}</strong>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route('admin.obat.rekapitulasi.detail', ['obat' => $obat->id]) }}?bulan={{ $bulan }}&tahun={{ $tahun }}"
                                class="btn btn-info btn-sm" title="Detail Rekapitulasi">
                                <i class="fas fa-chart-bar"></i>
                            </a>
                            <a href="{{ route('admin.obat.edit', $obat->id) }}"
                                class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i> Edit
                            </a>
                            <form action="{{ route('admin.obat.destroy', $obat) }}" method="POST" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-danger btn-sm"
                                    onclick="return confirm('Hapus obat ini dari {{ $obat->unit->nama ?? 'unit ini' }}? Riwayat pemakaian dan penerimaannya tetap tersimpan.')">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 11 + $daysInMonth }}" class="text-center py-4">
                        <i class="fas fa-box-open fa-2x text-muted mb-2"></i><br>
                        Belum ada data obat untuk bulan {{ \Carbon\Carbon::create()->month($bulan)->format('F') }} {{ $tahun }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

 {{-- {{ $obats->links('pagination::bootstrap-5') }} --}}

    @include('obat.modal-penerimaan-obat')
</div>
    
<div class="d-flex justify-content-between align-items-center gap-3 mt-4">
    {{-- KIRI: Validasi dan status --}}
    <div class="d-flex align-items-center gap-3">
            @if ($isValidated)
                <div class="alert alert-success mb-0 py-2 px-3 fs-6">
                    <i class="fas fa-lock me-1"></i>
                    <strong>Data bulan {{ $bulan }} tahun {{ $tahun }} telah divalidasi.</strong>
                </div>

                <form action="{{ route('admin.obat.rekapitulasi-obat.batalkan-validasi-global') }}" method="POST" onsubmit="return confirm('Yakin ingin membatalkan validasi bulan {{ $bulan }} tahun {{ $tahun }}?')">
                    @csrf
                    <input type="hidden" name="bulan" value="{{ $bulan }}">
                    <input type="hidden" name="tahun" value="{{ $tahun }}">
                    <button class="btn btn-warning ms-2">
                        <i class="fas fa-unlock"></i> Batalkan Validasi
                    </button>
                </form>
            @else
                <form action="{{ route('admin.obat.rekapitulasi-obat.validasi-global') }}" method="POST" onsubmit="return confirm('Validasi data bulan {{ $bulan }} tahun {{ $tahun }}?')">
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
