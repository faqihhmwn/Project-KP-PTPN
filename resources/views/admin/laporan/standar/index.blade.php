@extends('layouts.admin-lte.app')

@section('title', "Laporan {$jenis->judul()}")

@section('content')
<div class="container mt-4">
    <h3 class="mb-4">Laporan {{ $jenis->judul() }} (Admin)</h3>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card mb-4">
        <div class="card-header fw-bold">Input Data Atas Nama Unit</div>
        <div class="card-body">
            <form method="POST" action="{{ $jenis->route('store') }}">
                @csrf
                <div class="row mb-3">
                    <div class="col-md-3">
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
                <button type="submit" class="btn btn-primary mt-3">Simpan Data</button>
            </form>
        </div>
    </div>

    @include('laporan.standar.data-tersimpan')
</div>
@endsection
