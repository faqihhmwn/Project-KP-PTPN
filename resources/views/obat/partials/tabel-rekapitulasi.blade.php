{{--
    Tabel input harian, dipakai halaman rekapitulasi unit dan admin.

    $rekap berisi RekapObatSebulan per ID obat; semua angkanya sudah dihitung di controller.
    Kelas dan atribut data-* dibaca oleh skrip-rekapitulasi.
--}}
@use('App\Support\NamaBulan')

<style>
    .table-container {
        background-color: white;
        padding: 20px;
        border-radius: 10px;
        overflow-x: auto;
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
    }

    .table-container table {
        width: max-content;
        min-width: 100%;
        border-collapse: collapse;
    }

    .table-container thead {
        background-color: #0077c0;
        color: white;
    }

    .table-container th,
    .table-container td {
        border: 1px solid #ccc;
        padding: 8px;
        text-align: center;
        white-space: nowrap;
        font-size: 12px;
    }

    .table-container th {
        font-weight: bold;
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .daily-input {
        width: 60px;
        padding: 4px;
        text-align: center;
        border: 1px solid #ddd;
        border-radius: 3px;
    }

    .table-container tbody tr:nth-child(even) {
        background-color: #f9f9f9;
    }

    .table-container tbody tr:hover {
        background-color: #e3f2fd;
    }
</style>

<div class="table-container">
    <div id="rekapNotif" class="alert d-none mb-3"></div>
    <table>
        <thead>
            <tr>
                <th rowspan="2">No</th>
                <th rowspan="2">Unit</th>
                <th rowspan="2">Nama Obat</th>
                <th rowspan="2">Jenis</th>
                <th rowspan="2">Harga Satuan</th>
                <th rowspan="2">Stok Awal</th>
                <th rowspan="2">Bulan</th>
                <th rowspan="2">Tahun</th>
                <th colspan="{{ $daysInMonth }}">Penggunaan Harian (Tanggal)</th>
                <th rowspan="2">Sisa Stok</th>
                <th rowspan="2">Total Biaya</th>
                <th rowspan="2">Aksi</th>
            </tr>
            <tr>
                @for ($day = 1; $day <= $daysInMonth; $day++)
                    <th>{{ $day }}</th>
                @endfor
            </tr>
        </thead>
        <tbody id="obatTableBody">
            @forelse ($obats as $obat)
                @php $isi = $rekap[$obat->id]; @endphp
                <tr data-obat-name="{{ strtolower($obat->nama_obat) }}" data-obat-jenis="{{ strtolower($obat->jenis_obat ?? '') }}"
                    data-obat-row="{{ $obat->id }}" data-stok-awal="{{ $isi->stokAwal }}">
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $obat->unit->nama ?? 'N/A' }}</td>
                    <td>{{ $obat->nama_obat }}</td>
                    <td>{{ $obat->jenis_obat ?? '-' }}</td>
                    <td>Rp {{ number_format($isi->hargaBulanIni(), 0, ',', '.') }}</td>
                    <td class="stok-awal" data-obat-id="{{ $obat->id }}">{{ $isi->stokAwal }}</td>
                    <td>{{ NamaBulan::dari($bulan) }}</td>
                    <td>{{ $tahun }}</td>
                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day); @endphp
                        <td>
                            <div style="display: flex; flex-direction: column;">
                                <input type="number" class="daily-input" inputmode="numeric" min="0" autocomplete="off"
                                    value="{{ $isi->keluar($tanggal) }}" data-nilai-lama="{{ $isi->keluar($tanggal) }}"
                                    data-obat-id="{{ $obat->id }}" data-tanggal="{{ $tanggal }}"
                                    data-harga-satuan="{{ $isi->harga($tanggal) }}" data-jumlah-masuk="{{ $isi->masuk($tanggal) }}"
                                    @readonly($isValidated)>
                                @if ($isi->masuk($tanggal) > 0)
                                    <small class="text-success fw-bold">+{{ $isi->masuk($tanggal) }}</small>
                                @endif
                            </div>
                        </td>
                    @endfor
                    <td class="sisa-stok" id="sisa-stok-{{ $obat->id }}">{{ $isi->sisaStok() }}</td>
                    <td class="total-biaya" id="total-biaya-{{ $obat->id }}">
                        <strong>Rp {{ number_format($isi->totalBiaya(), 0, ',', '.') }}</strong>
                    </td>
                    <td>
                        <div class="btn-group btn-group-sm">
                            <a href="{{ route($rute.'rekapitulasi.detail', ['obat' => $obat->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                class="btn btn-info btn-sm" title="Detail Rekapitulasi">
                                <i class="fas fa-chart-bar"></i>
                            </a>
                            @auth('admin')
                                <a href="{{ route('admin.obat.edit', $obat->id) }}" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i> Edit
                                </a>
                                <form action="{{ route('admin.obat.destroy', $obat) }}" method="POST" class="d-inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm"
                                        onclick="return confirm('Hapus obat ini dari {{ $obat->unit->nama ?? 'unit ini' }}? Riwayat pemakaian dan penerimaannya tetap tersimpan.')">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 11 + $daysInMonth }}" class="text-center py-4">
                        Belum ada data obat untuk bulan {{ NamaBulan::periode($bulan, $tahun) }}
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    @include('obat.modal-penerimaan-obat')
</div>
