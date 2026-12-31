@extends('layouts.admin-lte.app')

@section('title', 'Daftar Obat')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Daftar Obat</h1>
            <p class="sk-sub">Obat yang terdaftar di unit Anda beserta sisa stoknya bulan ini.</p>
        </div>
        <div class="sk-aksi sk-aksi-penuh">
            <a href="{{ route('obat.dashboard') }}" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Kembali ke Farmasi</a>
            <a href="{{ route('obat.rekapitulasi') }}" class="btn btn-outline-primary"><i class="bi bi-table"></i> Rekapitulasi</a>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    <div class="card">
        <div class="card-header">
            <form method="GET" action="{{ route('obat.index') }}" class="flex-grow-1" style="max-width: 32rem">
                <div class="input-group">
                    <input type="text" name="search" class="form-control" placeholder="Cari nama atau jenis obat..." aria-label="Cari nama atau jenis obat" value="{{ request('search') }}">
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i> Cari</button>
                    @if (request('search'))
                        <a href="{{ route('obat.index') }}" class="btn btn-outline-secondary" aria-label="Hapus pencarian"><i class="bi bi-x-lg"></i></a>
                    @endif
                </div>
            </form>
            <span class="text-muted sk-angka">Total: {{ $obats->count() }} obat</span>
        </div>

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
                    </tr>
                </thead>
                <tbody>
                    @forelse ($obats as $index => $obat)
                        <tr>
                            <td>{{ $index + 1 }}</td>
                            <td>{{ $obat->unit->nama ?? '-' }}</td>
                            <td class="fw-semibold">{{ $obat->nama_obat ?? '-' }}</td>
                            <td>{{ $obat->jenis_obat ?? '-' }}</td>
                            <td class="sk-tetap">{{ $obat->expired_date ? \Carbon\Carbon::parse($obat->expired_date)->format('d/m/Y') : '-' }}</td>
                            <td class="text-end sk-tetap">Rp{{ number_format($obat->harga_satuan, 0, ',', '.') }}</td>
                            <td>{{ $obat->satuan }}</td>
                            <td class="text-end">{{ number_format($obat->stok_awal, 0, ',', '.') }}</td>
                            <td class="text-end">@include('obat.partials.lencana-stok', ['stok' => $stokSisa[$obat->id]])</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <div class="sk-kosong">
                                    <i class="bi bi-capsule"></i>
                                    <strong>Belum ada data obat.</strong>
                                    {{ request('search') ? 'Tidak ada obat yang cocok dengan pencarian ini.' : 'Obat akan muncul di sini setelah terdaftar untuk unit ini.' }}
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
