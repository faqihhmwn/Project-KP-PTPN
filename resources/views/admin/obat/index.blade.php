@extends('layouts.admin-lte.app')

@section('title', 'Daftar Obat')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Daftar Obat</h1>
            <p class="sk-sub">Pilih unit untuk melihat obat beserta sisa stoknya bulan ini.</p>
        </div>
        <div class="sk-aksi sk-aksi-penuh">
            <a href="{{ route('admin.obat.dashboard') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Farmasi</a>
            <a href="{{ route('admin.obat.rekapitulasi') }}" class="btn btn-outline-primary"><i class="bi bi-table"></i> Rekapitulasi</a>
            <a href="{{ route('admin.obat.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> Tambah Obat</a>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('admin.obat.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4 col-lg-3">
                    <label class="form-label" for="unit_id">Unit</label>
                    <select name="unit_id" id="unit_id" class="form-select" onchange="this.form.submit()">
                        <option value="">-- Pilih Unit --</option>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected(request('unit_id') == $unit->id)>{{ $unit->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md col-lg-5">
                    <label class="form-label" for="search">Cari obat</label>
                    <div class="input-group">
                        <input type="text" name="search" id="search" class="form-control" placeholder="Nama atau jenis obat..." value="{{ request('search') }}">
                        <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
                        @if (request('search'))
                            <a href="{{ route('admin.obat.index', ['unit_id' => request('unit_id')]) }}" class="btn btn-outline-secondary" aria-label="Hapus pencarian"><i class="bi bi-x-lg"></i></a>
                        @endif
                    </div>
                </div>
                @if ($unitId)
                    <div class="col-12 col-lg text-lg-end text-muted sk-angka">Total: {{ $obats->total() }} obat</div>
                @endif
            </form>
        </div>

        @if (! $unitId)
            <div class="sk-kosong">
                <i class="bi bi-hospital"></i>
                <strong>Unit belum dipilih</strong>
                Silakan pilih unit untuk menampilkan daftar obat.
            </div>
        @else
            <div class="table-responsive sk-tabel sk-tabel-tinggi">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Unit</th>
                            <th>Nama Obat</th>
                            <th>Jenis</th>
                            <th>Kedaluwarsa</th>
                            <th class="text-end">Harga Satuan</th>
                            <th>Satuan</th>
                            <th class="text-end">Stok Awal</th>
                            <th class="text-end">Stok Sisa</th>
                            <th class="text-end">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($obats as $index => $obat)
                            <tr>
                                <td>{{ $obats->firstItem() + $index }}</td>
                                <td>{{ $obat->unit->nama ?? '-' }}</td>
                                <td class="fw-semibold">{{ $obat->nama_obat ?? '-' }}</td>
                                <td>{{ $obat->jenis_obat ?? '-' }}</td>
                                <td class="sk-tetap">{{ $obat->expired_date ? \Carbon\Carbon::parse($obat->expired_date)->format('d/m/Y') : '-' }}</td>
                                <td class="text-end sk-tetap">Rp{{ number_format($obat->harga_satuan, 0, ',', '.') }}</td>
                                <td>{{ $obat->satuan }}</td>
                                <td class="text-end">{{ number_format($obat->stok_awal, 0, ',', '.') }}</td>
                                <td class="text-end">@include('obat.partials.lencana-stok', ['stok' => $stokSisa[$obat->id]])</td>
                                <td>
                                    <div class="sk-aksi-baris">
                                        <a href="{{ route('admin.obat.show', $obat) }}" class="btn btn-secondary btn-sm" title="Detail" aria-label="Detail {{ $obat->nama_obat }}">
                                            <i class="bi bi-eye"></i>
                                        </a>
                                        <a href="{{ route('admin.obat.edit', ['obat' => $obat->id, 'return_url' => request()->fullUrl()]) }}"
                                            class="btn btn-secondary btn-sm" title="Edit" aria-label="Edit {{ $obat->nama_obat }}">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>
                                        <form action="{{ route('admin.obat.destroy', $obat) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus" aria-label="Hapus {{ $obat->nama_obat }}"
                                                onclick="return confirm('Hapus obat ini dari {{ $obat->unit->nama ?? 'unit ini' }}?\n\n📌 {{ $obat->nama_obat }}\n\nObat hilang dari daftar, tetapi riwayat pemakaian dan penerimaannya tetap tersimpan.')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10">
                                    <div class="sk-kosong">
                                        <i class="bi bi-capsule"></i>
                                        <strong>Belum ada data obat.</strong>
                                        @if (request('search'))
                                            Tidak ada obat yang cocok dengan pencarian ini.
                                        @else
                                            <a href="{{ route('admin.obat.create') }}" class="btn btn-primary mt-3">
                                                <i class="bi bi-plus-lg"></i> Tambah Obat Pertama
                                            </a>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($obats->hasPages())
            <div class="card-footer bg-transparent">
                {{ $obats->appends(request()->query())->links('vendor.pagination.bootstrap-5') }}
            </div>
        @endif
    </div>
@endsection
