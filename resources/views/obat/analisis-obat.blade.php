@extends('layouts.admin-lte.app')

@section('title', 'Analisis Penggunaan Obat')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Analisis Penggunaan Obat</h1>
            <p class="sk-sub">Telusuri pemakaian obat menurut rentang tanggal, nama, atau jenis.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route($rute.'analisis.obat') }}" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-lg">
                    <label for="start_date" class="form-label">Dari Tanggal</label>
                    <input type="date" name="start_date" id="start_date" value="{{ request('start_date') }}" class="form-control">
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label for="end_date" class="form-label">Sampai Tanggal</label>
                    <input type="date" name="end_date" id="end_date" value="{{ request('end_date') }}" class="form-control">
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label for="obat" class="form-label">Nama Obat</label>
                    <input type="text" name="obat" id="obat" value="{{ request('obat') }}" class="form-control">
                </div>
                <div class="col-12 col-sm-6 col-lg">
                    <label for="jenis" class="form-label">Jenis Obat</label>
                    <input type="text" name="jenis" id="jenis" value="{{ request('jenis') }}" class="form-control">
                </div>
                <div class="col-12 col-lg-auto d-grid">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-funnel"></i> Tampilkan</button>
                </div>
            </form>
        </div>

        <div class="card-header">
            <h2 class="sk-kartu-judul">Riwayat pemakaian</h2>
            <form action="{{ route($rute.'analisis.obat.export') }}" method="GET" class="sk-aksi sk-aksi-penuh">
                <input type="hidden" name="obat" value="{{ request('obat') }}">
                <input type="hidden" name="jenis" value="{{ request('jenis') }}">
                <input type="hidden" name="start_date" value="{{ request('start_date') }}">
                <input type="hidden" name="end_date" value="{{ request('end_date') }}">
                <button type="submit" class="btn btn-outline-success">
                    <i class="bi bi-file-earmark-excel"></i> Export Excel
                </button>
            </form>
        </div>

        <div class="table-responsive sk-tabel sk-tabel-tinggi">
            <table class="table table-hover">
                <thead>
                    <tr>
                        <th>Nama Obat</th>
                        <th>Jenis</th>
                        <th>Tanggal</th>
                        <th class="text-end">Jumlah Keluar</th>
                        <th>Unit</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($data as $row)
                        <tr>
                            <td class="fw-semibold">{{ $row->obat->nama_obat ?? 'Obat tidak ditemukan' }}{{ $row->obat?->trashed() ? ' (dihapus)' : '' }}</td>
                            <td>{{ $row->obat->jenis_obat ?? '-' }}</td>
                            <td class="sk-tetap">{{ \Carbon\Carbon::parse($row->tanggal)->translatedFormat('d M Y') }}</td>
                            <td class="text-end">{{ $row->jumlah_keluar }}</td>
                            <td>{{ $row->unit->nama ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <div class="sk-kosong">
                                    <i class="bi bi-search"></i>
                                    <strong>Tidak ada data ditemukan.</strong>
                                    Perlebar rentang tanggal atau kosongkan nama dan jenis obat.
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
