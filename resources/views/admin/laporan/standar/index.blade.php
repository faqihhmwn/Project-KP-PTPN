@extends('layouts.admin-lte.app')

@section('title', "Laporan {$jenis->judul()}")

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Laporan {{ $jenis->judul() }} (Admin)</h1>
            <p class="sk-sub">Isi laporan atas nama unit, atau periksa data yang sudah dikirim setiap unit.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card">
        <div class="card-header"><h2 class="sk-kartu-judul">Input Data Atas Nama Unit</h2></div>
        <div class="card-body">
            <form method="POST" action="{{ $jenis->route('store') }}">
                @csrf
                <div class="row g-3 mb-4">
                    <div class="col-12 col-lg-3">
                        <label for="unit_id_input" class="form-label">Unit <span class="text-danger">*</span></label>
                        <select name="unit_id" id="unit_id_input" class="form-select" required>
                            <option value="">-- Pilih Unit --</option>
                            @foreach ($units as $unit)
                                <option value="{{ $unit->id }}">{{ $unit->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    @include('laporan.standar.pilihan-periode')
                </div>
                @include('laporan.standar.isian-jumlah')
                <div class="sk-aksi-form sk-aksi-penuh">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Data</button>
                </div>
            </form>
        </div>
    </div>

    @include('laporan.standar.data-tersimpan')
@endsection
