@extends('layouts.admin-lte.app')

@section('title', 'Farmasi')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Farmasi</h1>
            <p class="sk-sub">Kelola daftar obat, catat pemakaian harian, dan pantau stok.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card">
        <div class="card-body sk-kpi">
            <span class="sk-kpi-ikon"><i class="bi bi-capsule-pill"></i></span>
            <div>
                <p class="sk-kpi-label">Total obat terdaftar</p>
                <p class="sk-kpi-nilai">{{ number_format($totalObat, 0, ',', '.') }} jenis obat</p>
            </div>
        </div>
    </div>

    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
        @foreach ([
            ['rekapitulasi', 'bi-table', 'Rekapitulasi', 'Isi pemakaian obat per tanggal dan tambah stok masuk.'],
            ['index', 'bi-list-ul', 'Daftar Obat', 'Lihat harga, tanggal kedaluwarsa, dan sisa stok.'],
            ['analisis.obat', 'bi-graph-up', 'Analisis Obat', 'Telusuri pemakaian menurut tanggal, nama, atau jenis.'],
        ] as [$tujuan, $ikon, $judul, $keterangan])
            <div class="col">
                <a href="{{ route($rute.$tujuan) }}" class="sk-pintas">
                    <span class="sk-kpi-ikon"><i class="bi {{ $ikon }}"></i></span>
                    <span>
                        <strong>{{ $judul }}</strong>
                        <small>{{ $keterangan }}</small>
                    </span>
                </a>
            </div>
        @endforeach
    </div>
@endsection
