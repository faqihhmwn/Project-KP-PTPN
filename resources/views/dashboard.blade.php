@extends('layouts.admin-lte.app')

@section('title', 'Dashboard')

@section('content')
    <div class="sk-kepala" id="welcome-alert">
        <div>
            <h1 class="sk-judul">Selamat datang, {{ $authUser->name }}</h1>
            <p class="sk-sub">
                @if ($is_admin)
                    Anda masuk sebagai Admin Pusat.
                @else
                    Ringkasan laporan kesehatan dan obat unit {{ $authUser->unit->nama ?? '-' }}.
                @endif
            </p>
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
                                <label class="form-label" for="unit_tampil">Unit</label>
                                <input type="text" id="unit_tampil" class="form-control" value="{{ $authUser->unit->nama ?? '' }}" disabled>
                                <input type="hidden" name="unit_id" value="{{ $authUser->unit_id }}">
                            </div>
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="bulan" class="form-label">Bulan</label>
                                <select name="bulan" id="bulan" class="form-select">
                                    <option value="">Semua Bulan</option>
                                    @foreach (App\Support\NamaBulan::SEMUA as $nomor => $nama)
                                        <option value="{{ $nomor }}" @selected($bulan == $nomor)>{{ $nama }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="tahun" class="form-label">Tahun</label>
                                <select name="tahun" id="tahun" class="form-select">
                                    <option value="">Semua Tahun</option>
                                    @for ($y = date('Y'); $y >= 2000; $y--)
                                        <option value="{{ $y }}" @selected($tahun == $y)>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-12 col-sm-6 col-lg">
                                <label for="search" class="form-label">Cari Subkategori</label>
                                <input type="text" name="search" id="search" class="form-control" value="{{ request('search') }}"
                                    placeholder="Ketik nama subkategori...">
                            </div>
                            <div class="col-12 col-lg-auto d-grid">
                                <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan Laporan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="sk-kepala align-items-center">
                    <p class="sk-sub my-0">
                        @if ($bulan && $tahun)
                            Periode <strong>{{ App\Support\NamaBulan::periode($bulan, $tahun) }}</strong>
                        @else
                            Pilih bulan dan tahun untuk mengunduh rekap satu periode.
                        @endif
                    </p>
                    <div class="sk-aksi sk-aksi-penuh">
                        <a href="{{ route('dashboard.export-rekap', ['bulan' => $bulan, 'tahun' => $tahun]) }}"
                            @class(['btn btn-outline-success', 'disabled' => ! $bulan || ! $tahun]) @if (! $bulan || ! $tahun) aria-disabled="true" tabindex="-1" @endif target="_blank">
                            <i class="bi bi-file-earmark-excel"></i> Export Rekap Laporan
                        </a>
                    </div>
                </div>

                @include('partials.dashboard.ringkasan', ['tautanDetail' => true])
            </div>
        @endif

        {{-- ======================= TAB OBAT ======================= --}}
        @if ($tab === 'obat')
            <div class="tab-pane fade show active" id="obat" role="tabpanel">
                <div class="card">
                    <div class="card-body">
                        <form method="GET" action="{{ route('dashboard') }}" class="row g-3 align-items-end">
                            <input type="hidden" name="tab" value="obat">
                            <div class="col-12 col-md">
                                <label class="form-label" for="unit_tampil">Unit</label>
                                <input type="text" id="unit_tampil" class="form-control" value="{{ $authUser->unit->nama ?? '' }}" disabled>
                                <input type="hidden" name="unit_id_obat" value="{{ $authUser->unit_id }}">
                            </div>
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
@endsection
