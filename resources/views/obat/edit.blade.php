@extends('layouts.admin-lte.app')

@section('title', 'Edit Obat')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Edit Obat: {{ $obat->nama_obat }}</h1>
            <p class="sk-sub">Unit {{ $obat->unit->nama ?? '-' }}. Perubahan hanya berlaku untuk obat di unit ini.</p>
        </div>
        <div class="sk-aksi">
            <a href="{{ $urlKembali }}" class="btn btn-secondary">
                <i class="bi bi-arrow-left"></i> Kembali ke {{ request()->has('return_url') ? 'Rekapitulasi' : 'Daftar Obat' }}
            </a>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card" style="max-width: 60rem">
        <div class="card-body">
            <form action="{{ route('obat.update', $obat) }}"
                method="POST">
                <input type="hidden" name="return_url" value="{{ $urlKembali }}">
                @csrf
                @method('PUT')

                <div class="mb-3">
                    <label for="unit" class="form-label">Unit</label>
                    <input type="text" class="form-control" id="unit" name="unit"
                        value="{{ $obat->unit->nama ?? 'Unit tidak ditemukan' }}" readonly>
                </div>

                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="mb-3">
                            <label for="nama_obat" class="form-label">Nama Obat <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('nama_obat') is-invalid @enderror"
                                id="nama_obat" name="nama_obat" value="{{ old('nama_obat', $obat->nama_obat) }}"
                                required>
                            @error('nama_obat')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="mb-3">
                            <label for="jenis_obat" class="form-label">Jenis/Kategori Obat</label>
                            <input type="text" class="form-control @error('jenis_obat') is-invalid @enderror"
                                id="jenis_obat" name="jenis_obat"
                                value="{{ old('jenis_obat', $obat->jenis_obat) }}"
                                placeholder="Contoh: Antibiotik, Analgesik, dll">
                            @error('jenis_obat')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="mb-3">
                            <label for="expired_date" class="form-label">Tanggal Kedaluwarsa</label>
                            <input type="date"
                                class="form-control @error('expired_date') is-invalid @enderror"
                                id="expired_date" name="expired_date"
                                value="{{ old('expired_date', optional($obat->expired_date)->format('Y-m-d')) }}">
                            @error('expired_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-12 col-md-6">
                        <div class="mb-3">
                            <label for="harga_satuan" class="form-label">Harga Satuan <span
                                    class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number"
                                    class="form-control sk-input-angka @error('harga_satuan') is-invalid @enderror"
                                    id="harga_satuan" name="harga_satuan"
                                    value="{{ old('harga_satuan', $obat->harga_satuan) }}" min="0"
                                    step="0.01" required>
                            </div>
                            @error('harga_satuan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="mb-3">
                            <label for="satuan" class="form-label">Satuan <span
                                    class="text-danger">*</span></label>
                            <select class="form-select @error('satuan') is-invalid @enderror" id="satuan"
                                name="satuan" required>
                                <option value="">Pilih Satuan</option>
                                <option value="tablet"
                                    {{ old('satuan', $obat->satuan) == 'tablet' ? 'selected' : '' }}>Tablet
                                </option>
                                <option value="kapsul"
                                    {{ old('satuan', $obat->satuan) == 'kapsul' ? 'selected' : '' }}>Kapsul
                                </option>
                                <option value="botol"
                                    {{ old('satuan', $obat->satuan) == 'botol' ? 'selected' : '' }}>Botol
                                </option>
                                <option value="ml"
                                    {{ old('satuan', $obat->satuan) == 'ml' ? 'selected' : '' }}>ML</option>
                                <option value="tube"
                                    {{ old('satuan', $obat->satuan) == 'tube' ? 'selected' : '' }}>Tube
                                </option>
                                <option value="ampul"
                                    {{ old('satuan', $obat->satuan) == 'ampul' ? 'selected' : '' }}>Ampul
                                </option>
                                <option value="vial"
                                    {{ old('satuan', $obat->satuan) == 'vial' ? 'selected' : '' }}>Vial
                                </option>
                                <option value="strip"
                                    {{ old('satuan', $obat->satuan) == 'strip' ? 'selected' : '' }}>Strip
                                </option>
                                <option value="pcs"
                                    {{ old('satuan', $obat->satuan) == 'pcs' ? 'selected' : '' }}>Pcs</option>
                            </select>
                            @error('satuan')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="keterangan" class="form-label">Keterangan</label>
                    <textarea class="form-control @error('keterangan') is-invalid @enderror" id="keterangan" name="keterangan"
                        rows="3" placeholder="Keterangan tambahan tentang obat ini...">{{ old('keterangan', $obat->keterangan) }}</textarea>
                    @error('keterangan')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="sk-aksi-form sk-aksi-penuh">
                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                    <a href="{{ $urlKembali }}" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Format input harga saat user mengetik
        document.getElementById('harga_satuan').addEventListener('input', function() {
            let value = this.value.replace(/[^\d]/g, '');
            this.value = value;
        });
    </script>
@endsection
