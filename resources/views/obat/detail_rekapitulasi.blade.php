@extends('layouts.admin-lte.app')

@section('title', 'Detail Rekapitulasi Obat')

@php
    $rekapPerHari = $rekapHarian->keyBy(fn ($rekap) => (int) date('d', strtotime($rekap->tanggal)));
    $totalKeluar = $rekapHarian->sum('jumlah_keluar');
    $totalBiaya = $rekapHarian->sum(fn ($rekap) => $rekap->jumlah_keluar * $obat->hargaPada($rekap));
@endphp

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">{{ $obat->nama_obat }}</h1>
            <p class="sk-sub">Rekapitulasi pemakaian obat {{ App\Support\NamaBulan::periode($bulan, $tahun) }}</p>
        </div>
        <div class="sk-aksi">
            <a href="{{ url()->previous() }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali</a>
        </div>
    </div>

    <div class="row g-3 mb-3 sk-rata">
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="sk-kartu-judul">Informasi Obat</h2></div>
                <div class="card-body">
                    <dl class="sk-rincian">
                        <div><dt>Unit</dt><dd>{{ $obat->unit->nama ?? '-' }}</dd></div>
                        <div><dt>Jenis/Kategori</dt><dd>{{ $obat->jenis_obat ?? '-' }}</dd></div>
                        <div><dt>Harga Satuan</dt><dd class="sk-angka">Rp {{ number_format($obat->harga_satuan, 0, ',', '.') }}</dd></div>
                        <div><dt>Satuan</dt><dd>{{ $obat->satuan }}</dd></div>
                    </dl>
                </div>
            </div>
        </div>
        <div class="col-12 col-lg-6">
            <div class="card">
                <div class="card-header"><h2 class="sk-kartu-judul">Total {{ App\Support\NamaBulan::periode($bulan, $tahun) }}</h2></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6">
                            <p class="sk-kpi-label">Total keluar</p>
                            <p class="sk-kpi-nilai">{{ $totalKeluar }}</p>
                        </div>
                        <div class="col-6">
                            <p class="sk-kpi-label">Total biaya</p>
                            <p class="sk-kpi-nilai">Rp {{ number_format($totalBiaya, 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h2 class="sk-kartu-judul">Rekapitulasi harian</h2></div>
        <div class="table-responsive sk-tabel sk-rekap">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Jumlah Keluar</th>
                        <th>Total Biaya</th>
                    </tr>
                </thead>
                <tbody>
                    @for ($day = 1; $day <= \Carbon\Carbon::create($tahun, $bulan)->daysInMonth; $day++)
                        @php
                            $rekap = $rekapPerHari[$day] ?? null;
                            $jumlahKeluar = $rekap->jumlah_keluar ?? 0;
                            $biaya = $jumlahKeluar * $obat->hargaPada($rekap);
                        @endphp
                        <tr>
                            <td>{{ sprintf('%02d', $day) }}</td>
                            <td class="{{ $jumlahKeluar > 0 ? 'fw-semibold' : 'text-muted' }}">{{ $jumlahKeluar > 0 ? $jumlahKeluar.' '.$obat->satuan : '-' }}</td>
                            <td class="{{ $biaya > 0 ? 'fw-semibold' : 'text-muted' }}">{{ $biaya > 0 ? 'Rp '.number_format($biaya, 0, ',', '.') : '-' }}</td>
                        </tr>
                    @endfor
                    <tr class="sk-baris-total">
                        <td>Total</td>
                        <td>{{ $totalKeluar }} {{ $obat->satuan }}</td>
                        <td>Rp {{ number_format($totalBiaya, 0, ',', '.') }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
@endsection
