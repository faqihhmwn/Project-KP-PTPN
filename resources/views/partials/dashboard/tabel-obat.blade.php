<div class="card">
    <div class="card-header">
        <h2 class="sk-kartu-judul">Daftar obat</h2>
        <span class="text-muted sk-angka">{{ number_format($obats->count(), 0, ',', '.') }} obat</span>
    </div>
    <div class="table-responsive sk-tabel sk-tabel-tinggi">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Unit</th>
                    <th>Nama Obat</th>
                    <th>Jenis</th>
                    <th class="text-end">Harga</th>
                    <th class="text-end">Stok Awal</th>
                    <th class="text-end">Stok Sisa</th>
                    <th>Satuan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($obats as $obat)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $obat->unit->nama ?? '-' }}</td>
                        <td class="fw-semibold">{{ $obat->nama_obat }}</td>
                        <td>{{ $obat->jenis_obat ?? '-' }}</td>
                        <td class="text-end sk-tetap">Rp {{ number_format($obat->harga_satuan, 0, ',', '.') }}</td>
                        <td class="text-end">{{ number_format($obat->stok_awal, 0, ',', '.') }}</td>
                        <td class="text-end">@include('obat.partials.lencana-stok', ['stok' => $obat->stok_sisa])</td>
                        <td>{{ $obat->satuan }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8">
                            <div class="sk-kosong">
                                <i class="bi bi-capsule"></i>
                                <strong>Tidak ada data obat yang cocok</strong>
                                Ubah nama atau jenis obat pada filter di atas.
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
