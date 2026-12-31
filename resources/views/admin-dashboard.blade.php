@extends('layouts.admin-lte.app')

@section('title', 'Dashboard')

@section('content')
    <div class="sk-kepala" id="welcome-alert">
        <div>
            <h1 class="sk-judul">Selamat datang, {{ $authUser->name }}</h1>
            <p class="sk-sub">Anda masuk sebagai Admin Pusat. Pantau laporan kesehatan dan obat dari semua unit.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    @include('partials.dashboard.tab')

    <div class="tab-content" id="dashboardTabContent">

        {{-- ======================= TAB LAPORAN ======================= --}}
        @if ($tab === 'laporan')
            <div class="tab-pane fade show active" id="laporan" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="{{ route('dashboard') }}" class="row g-3 align-items-end">
                            <input type="hidden" name="tab" value="laporan">
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="unit_id" class="form-label">Unit</label>
                                <select name="unit_id" class="form-select" id="unit_id">
                                    <option value="">Semua Unit</option>
                                    @foreach ($units as $unit)
                                        <option value="{{ $unit->id }}" @selected($unitId == $unit->id)>{{ $unit->nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="bulan" class="form-label">Bulan</label>
                                <select name="bulan" class="form-select" id="bulan">
                                    <option value="">Semua Bulan</option>
                                    @foreach (App\Support\NamaBulan::SEMUA as $nomor => $nama)
                                        <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="tahun" class="form-label">Tahun</label>
                                <select name="tahun" class="form-select" id="tahun">
                                    <option value="">Semua Tahun</option>
                                    @for ($y = date('Y'); $y >= 2000; $y--)
                                        <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="search" class="form-label">Cari Subkategori</label>
                                <input type="text" name="search" class="form-control" id="search" value="{{ $searchSubkategori }}" placeholder="Ketik nama subkategori...">
                            </div>
                            <div class="col-12 col-lg-auto d-grid">
                                <button class="btn btn-primary" type="submit"><i class="bi bi-funnel"></i> Tampilkan Laporan</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Validasi dan export satu periode --}}
                @if ($is_admin)
                    <div class="card">
                        <div class="card-header">
                            <h2 class="sk-kartu-judul">
                                Status periode{{ $bulan && $tahun ? ' '.App\Support\NamaBulan::periode($bulan, $tahun) : '' }}
                            </h2>
                            @if ($validationStatus)
                                <span class="sk-lencana sk-lencana-kunci"><i class="bi bi-lock-fill"></i> Terkunci, sudah disetujui</span>
                            @elseif ($bulan && $tahun)
                                <span class="sk-lencana sk-lencana-tunggu"><i class="bi bi-unlock-fill"></i> Terbuka, belum disetujui</span>
                            @else
                                <span class="sk-lencana">Periode belum dipilih</span>
                            @endif
                        </div>
                        <div class="card-body sk-kepala align-items-center mb-0">
                            <p class="mb-0">
                                @if ($validationStatus)
                                    Periode ini divalidasi pada {{ $validationStatus->approved_at->translatedFormat('d M Y, H:i') }}. Unit tidak bisa mengubah datanya sampai validasi dibatalkan.
                                @else
                                    Pilih bulan dan tahun untuk mengaktifkan tombol validasi. Validasi mengunci laporan periode itu di semua unit.
                                @endif
                            </p>
                            <div class="sk-aksi sk-aksi-penuh">
                                <a href="{{ route('dashboard.export-rekap', ['bulan' => $bulan, 'tahun' => $tahun, 'unit_id' => $unitId]) }}"
                                    @class(['btn btn-outline-success', 'disabled' => ! $bulan || ! $tahun]) @if (! $bulan || ! $tahun) aria-disabled="true" tabindex="-1" @endif target="_blank">
                                    <i class="bi bi-file-earmark-excel"></i> Export Rekap Laporan
                                </a>
                                @if ($validationStatus)
                                    <form method="POST" action="{{ route('dashboard.unvalidate') }}" onsubmit="return confirm('Anda yakin ingin membatalkan validasi untuk periode ini?')">
                                        @csrf
                                        <input type="hidden" name="bulan" value="{{ $bulan }}">
                                        <input type="hidden" name="tahun" value="{{ $tahun }}">
                                        <button type="submit" class="btn btn-outline-danger"><i class="bi bi-unlock-fill"></i> Batalkan Validasi</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('dashboard.validate') }}">
                                        @csrf
                                        <input type="hidden" name="bulan" value="{{ $bulan }}" id="bulan_hidden">
                                        <input type="hidden" name="tahun" value="{{ $tahun }}" id="tahun_hidden">
                                        <button type="submit" id="validate_button" class="btn btn-primary" disabled>
                                            <i class="bi bi-check-circle-fill"></i> Validasi Periode
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @endif

                @include('partials.dashboard.ringkasan', ['tautanDetail' => false])
            </div>
        @endif

        {{-- ======================= TAB OBAT ======================= --}}
        @if ($tab === 'obat')
            <div class="tab-pane fade show active" id="obat" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="{{ route('dashboard') }}" class="row g-3 align-items-end">
                            <input type="hidden" name="tab" value="obat">
                            @if ($is_admin)
                                <div class="col-12 col-md">
                                    <label for="unit_id_obat" class="form-label">Unit</label>
                                    <select name="unit_id_obat" class="form-select" id="unit_id_obat">
                                        <option value="">Semua Unit</option>
                                        @foreach ($units as $unit)
                                            <option value="{{ $unit->id }}" @selected($unitIdObat == $unit->id)>{{ $unit->nama }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endif
                            <div class="col-12 col-md">
                                <label for="search_nama" class="form-label">Nama Obat</label>
                                <input type="text" name="search_nama" id="search_nama" class="form-control" value="{{ $searchNamaObat }}" placeholder="Masukkan nama obat...">
                            </div>
                            <div class="col-12 col-md">
                                <label for="search_jenis" class="form-label">Jenis Obat</label>
                                <input type="text" name="search_jenis" id="search_jenis" class="form-control" value="{{ request('search_jenis') }}"
                                    placeholder="Masukkan jenis obat...">
                            </div>
                            <div class="col-12 col-lg-auto d-grid">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan Daftar Obat</button>
                            </div>
                        </form>
                    </div>
                </div>

                @include('partials.dashboard.tabel-obat')
            </div>
        @endif
    </div>

@if ($tab === 'laporan')
@if (!$validationStatus)
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const validateButton = document.getElementById('validate_button');
        const bulanFilter = document.getElementById('bulan');
        const tahunFilter = document.getElementById('tahun');
        const bulanHidden = document.getElementById('bulan_hidden');
        const tahunHidden = document.getElementById('tahun_hidden');

        function checkValidatability() {
            const bulan = bulanFilter.value;
            const tahun = tahunFilter.value;

            if (bulanHidden) bulanHidden.value = bulan;
            if (tahunHidden) tahunHidden.value = tahun;

            if (validateButton && bulan && tahun) {
                validateButton.disabled = false;
                const bulanName = bulanFilter.options[bulanFilter.selectedIndex].text;
                validateButton.innerHTML = `<i class="bi bi-check-circle-fill"></i> Validasi Laporan ${bulanName.trim()} ${tahun} untuk SEMUA UNIT`;
            } else {
                validateButton.disabled = true;
                validateButton.innerHTML = `<i class="bi bi-check-circle-fill"></i> Validasi Periode`;
            }
        }

        checkValidatability();
        bulanFilter.addEventListener('change', checkValidatability);
        tahunFilter.addEventListener('change', checkValidatability);
    });
</script>
@endif
@endif
@endsection
