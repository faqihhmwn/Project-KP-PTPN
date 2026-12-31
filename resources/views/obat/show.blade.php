@extends('layouts.admin-lte.app')

@section('title', 'Detail Obat')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Detail Obat: {{ $obat->nama_obat }}</h1>
            <p class="sk-sub">Informasi obat, stok, dan pemakaian dua bulan terakhir.</p>
        </div>
        <div class="sk-aksi">
            <a href="{{ $urlKembali }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke {{ request()->has('return_url') ? 'Rekapitulasi' : 'Daftar Obat' }}
            </a>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="row g-3 sk-rata">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="sk-kartu-judul">Informasi Obat</h2></div>
                <div class="card-body">
                    <dl class="sk-rincian">
                        <div><dt>Unit</dt><dd>{{ $obat->unit->nama ?? '-' }}</dd></div>
                        <div><dt>Nama Obat</dt><dd>{{ $obat->nama_obat }}</dd></div>
                        <div><dt>Jenis/Kategori</dt><dd>{{ $obat->jenis_obat ?? '-' }}</dd></div>
                        <div><dt>Harga Satuan</dt><dd class="sk-angka">Rp {{ number_format($obat->harga_satuan, 0, ',', '.') }}</dd></div>
                        <div><dt>Satuan</dt><dd>{{ $obat->satuan }}</dd></div>
                        <div><dt>Keterangan</dt><dd>{{ $obat->keterangan ?? '-' }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="sk-kartu-judul">Informasi Stok</h2></div>
                <div class="card-body">
                    <dl class="sk-rincian">
                        <div><dt>Stok Awal</dt><dd class="sk-angka">{{ number_format($obat->stok_awal, 0, ',', '.') }}</dd></div>
                        <div><dt>Stok Sisa</dt><dd>@include('obat.partials.lencana-stok', ['stok' => $obat->stok_sisa])</dd></div>
                    </dl>
                </div>
            </div>
        </div>

        @foreach (['Pemakaian Bulan Ini' => $bulanIni, 'Pemakaian Bulan Lalu' => $bulanLalu] as $judul => $pemakaian)
            <div class="col-12 col-lg-6">
                <div class="card">
                    <div class="card-header"><h2 class="sk-kartu-judul">{{ $judul }}</h2></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-6">
                                <p class="sk-kpi-label">Jumlah pemakaian</p>
                                <p class="sk-kpi-nilai">{{ number_format($pemakaian['jumlah'], 0, ',', '.') }} {{ $obat->satuan }}</p>
                            </div>
                            <div class="col-6">
                                <p class="sk-kpi-label">Total biaya</p>
                                <p class="sk-kpi-nilai">Rp {{ number_format($pemakaian['biaya'], 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <p class="text-muted mt-3 mb-0">
                            {{ $pemakaian['inputTerakhir'] ? 'Input terakhir: '.$pemakaian['inputTerakhir']->translatedFormat('d M Y H:i') : 'Belum ada pemakaian yang dicatat.' }}
                        </p>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection
