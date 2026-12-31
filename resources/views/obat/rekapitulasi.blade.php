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
        <a href="/obat/dashboard" class="btn btn-secondary btn-sm">
            <i class="fas fa-arrow-left"></i> Kembali ke Farmasi
        </a>
    </div>

    @include('layout.parts.pesan')

    <!-- Controls -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <!-- Filter Bulan/Tahun -->
                <div class="col-md-6">
                    <form method="GET" class="d-flex gap-2" id="filterForm">
                        <select name="bulan" class="form-select" id="bulanSelect">
                            @for ($i = 1; $i <= 12; $i++)
                                <option value="{{ $i }}" {{ $bulan == $i ? 'selected' : '' }}>
                                    {{ \Carbon\Carbon::createFromDate(null, $i, 1)->format('F') }}
                                </option>
                            @endfor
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

    <!-- Table Container -->
    <div class="table-container">
        <div id="rekapNotif" class="alert d-none mb-3"></div>
        <!-- Tambahkan CSRF Token untuk keamanan -->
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
                        <td>
                            @php
                                $rekapPertama = \App\Models\RekapitulasiObat::where('obat_id', $obat->id)
                                    ->where('unit_id', Auth::user()->unit_id)
                                    ->where('bulan', $bulan)
                                    ->where('tahun', $tahun)
                                    ->where('jumlah_keluar', '>', 0)
                                    ->orderBy('tanggal')
                                    ->first();
                            @endphp
                            Rp {{ number_format($obat->hargaPada($rekapPertama), 0, ',', '.') }}
                        </td>
                        <td class="stok-awal" data-obat-id="{{ $obat->id }}">
                            {{ $obat->stokAwal($bulan, $tahun) }}
                        </td>
                        <td>{{ \Carbon\Carbon::createFromDate(null, $bulan, 1)->format('F') }}</td>
                        <td>{{ $tahun }}</td>
                        @php $totalBiaya = 0; @endphp
                        @for ($day = 1; $day <= $daysInMonth; $day++)
                            @php
                                $tanggal = \Carbon\Carbon::createFromDate($tahun, (int) $bulan, $day)->format('Y-m-d');

                                // Cek jumlah keluar (dari rekapitulasi_obat)
                                $rekapitulasi = \App\Models\RekapitulasiObat::where('obat_id', $obat->id)
                                    ->where('unit_id', Auth::user()->unit_id)
                                    ->where('tanggal', $tanggal)
                                    ->first();
                                $jumlahKeluar = $rekapitulasi->jumlah_keluar ?? 0;

                                // Cek jumlah masuk (dari penerimaan_obats)
                                $jumlahMasuk = \App\Models\PenerimaanObat::where('obat_id', $obat->id)
                                    ->where('unit_id', Auth::user()->unit_id)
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
                        <td class="total-biaya" id="total-biaya-{{ $obat->id }}"><strong>Rp
                                {{ number_format($totalBiaya, 0, ',', '.') }}</strong></td>
                        <td>
                            <div class="btn-group btn-group-sm">
                                <a href="{{ route('obat.rekapitulasi.detail', ['obat' => $obat->id]) }}?bulan={{ $bulan }}&tahun={{ $tahun }}"
                                    class="btn btn-info btn-sm" title="Detail Rekapitulasi">
                                    <i class="fas fa-chart-bar"></i>
                                </a>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="{{ 11 + $daysInMonth }}" style="text-align: center; padding: 20px;">
                            Belum ada data obat untuk bulan {{ \Carbon\Carbon::create()->month($bulan)->format('F') }}
                            {{ $tahun }}
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>



        {{-- ✅ Tempatkan include modal di sini (di luar div tombol) --}}
        @include('obat.modal-penerimaan-obat')

        

    </div>
    
    <div class="d-flex justify-content-end align-items-center gap-2 mt-3">

    {{-- Alert jika data sudah divalidasi --}}
    @if ($isValidated)
        <div class="alert alert-warning w-100">
            <i class="fas fa-lock"></i> Data bulan {{ $bulan }} tahun {{ $tahun }} sudah divalidasi dan tidak dapat dimodifikasi.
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
