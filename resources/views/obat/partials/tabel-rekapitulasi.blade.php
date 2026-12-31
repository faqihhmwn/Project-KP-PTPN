{{--
    Tabel input harian, dipakai halaman rekapitulasi unit dan admin.

    $rekap berisi RekapObatSebulan per ID obat; semua angkanya sudah dihitung di controller.
    Kelas daily-input, sisa-stok, total-biaya, dan atribut data-* dibaca oleh skrip-rekapitulasi.
    Tampilannya (kolom beku, lencana stok) ada di simpelkes.css bagian 8.
--}}
@use('App\Support\NamaBulan')

@php
    $statusStok = fn ($stok) => match (true) {
        $stok <= 0 => 'habis',
        $stok <= 10 => 'kritis',
        $stok <= 50 => 'menipis',
        default => 'aman',
    };
    $hariMinggu = collect(range(1, $daysInMonth))
        ->filter(fn ($hari) => Carbon\Carbon::create($tahun, $bulan, $hari)->isSunday())
        ->flip();
@endphp

{{-- Status simpan melayang di tepi layar agar tabel tidak bergeser saat pesannya muncul --}}
<div id="rekapNotif" class="alert sk-status-simpan d-none" role="status" aria-live="polite"></div>

<div class="table-container" tabindex="0" role="region" aria-label="Tabel pemakaian obat harian, bisa digeser ke samping">
    <table>
        <thead>
            <tr>
                <th rowspan="2" class="sk-kolom-no">No</th>
                <th rowspan="2" class="sk-kolom-konteks">Unit</th>
                <th rowspan="2" class="sk-kolom-nama">Nama Obat</th>
                <th rowspan="2">Jenis</th>
                <th rowspan="2" class="sk-num">Harga Satuan</th>
                <th rowspan="2" class="sk-num sk-kolom-stok">Stok Awal</th>
                <th rowspan="2" class="sk-kolom-konteks">Bulan</th>
                <th rowspan="2" class="sk-kolom-konteks">Tahun</th>
                <th colspan="{{ $daysInMonth }}">Penggunaan Harian (Tanggal)</th>
                <th rowspan="2" class="sk-num">Sisa Stok</th>
                <th rowspan="2" class="sk-num">Total Biaya</th>
                <th rowspan="2">Aksi</th>
            </tr>
            <tr>
                @for ($day = 1; $day <= $daysInMonth; $day++)
                    <th @class(['sk-minggu' => isset($hariMinggu[$day])]) @if (isset($hariMinggu[$day])) title="Hari Minggu" @endif>{{ $day }}</th>
                @endfor
            </tr>
        </thead>
        <tbody id="obatTableBody">
            @forelse ($obats as $obat)
                @php $isi = $rekap[$obat->id]; @endphp
                <tr data-obat-name="{{ strtolower($obat->nama_obat) }}" data-obat-jenis="{{ strtolower($obat->jenis_obat ?? '') }}"
                    data-obat-row="{{ $obat->id }}" data-stok-awal="{{ $isi->stokAwal }}" data-stok-status="{{ $statusStok($isi->sisaStok()) }}">
                    <td class="sk-kolom-no">{{ $loop->iteration }}</td>
                    <td class="sk-kolom-konteks">{{ $obat->unit->nama ?? 'N/A' }}</td>
                    <td class="sk-kolom-nama">{{ $obat->nama_obat }}</td>
                    <td>{{ $obat->jenis_obat ?? '-' }}</td>
                    <td class="sk-num">Rp {{ number_format($isi->hargaBulanIni(), 0, ',', '.') }}</td>
                    <td class="stok-awal sk-kolom-stok" data-obat-id="{{ $obat->id }}">{{ $isi->stokAwal }}</td>
                    <td class="sk-kolom-konteks">{{ NamaBulan::dari($bulan) }}</td>
                    <td class="sk-kolom-konteks">{{ $tahun }}</td>
                    @for ($day = 1; $day <= $daysInMonth; $day++)
                        @php $tanggal = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day); @endphp
                        <td @class(['sk-sel-hari', 'sk-minggu' => isset($hariMinggu[$day])])>
                            <div class="d-flex flex-column">
                                <input type="number" class="daily-input" inputmode="numeric" min="0" autocomplete="off"
                                    aria-label="Pemakaian {{ $obat->nama_obat }} tanggal {{ $day }}"
                                    value="{{ $isi->keluar($tanggal) }}" data-nilai-lama="{{ $isi->keluar($tanggal) }}"
                                    data-obat-id="{{ $obat->id }}" data-tanggal="{{ $tanggal }}"
                                    data-harga-satuan="{{ $isi->harga($tanggal) }}" data-jumlah-masuk="{{ $isi->masuk($tanggal) }}"
                                    @readonly($isValidated)>
                                @if ($isi->masuk($tanggal) > 0)
                                    <small title="Stok masuk tanggal {{ $day }}">+{{ $isi->masuk($tanggal) }}</small>
                                @endif
                            </div>
                        </td>
                    @endfor
                    <td class="sisa-stok" id="sisa-stok-{{ $obat->id }}">{{ $isi->sisaStok() }}</td>
                    <td class="total-biaya" id="total-biaya-{{ $obat->id }}">
                        <strong>Rp {{ number_format($isi->totalBiaya(), 0, ',', '.') }}</strong>
                    </td>
                    <td>
                        <div class="sk-aksi-baris">
                            <a href="{{ route($rute.'rekapitulasi.detail', ['obat' => $obat->id, 'bulan' => $bulan, 'tahun' => $tahun]) }}"
                                class="btn btn-secondary btn-sm" title="Detail Rekapitulasi" aria-label="Detail rekapitulasi {{ $obat->nama_obat }}">
                                <i class="bi bi-bar-chart-line"></i>
                            </a>
                            @auth('admin')
                                <a href="{{ route('admin.obat.edit', $obat->id) }}" class="btn btn-secondary btn-sm">
                                    <i class="bi bi-pencil-square"></i> Edit
                                </a>
                                <form action="{{ route('admin.obat.destroy', $obat) }}" method="POST">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus" aria-label="Hapus {{ $obat->nama_obat }}"
                                        onclick="return confirm('Hapus obat ini dari {{ $obat->unit->nama ?? 'unit ini' }}? Riwayat pemakaian dan penerimaannya tetap tersimpan.')">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            @endauth
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="{{ 11 + $daysInMonth }}">
                        <div class="sk-kosong text-start">
                            <strong>Belum ada data obat untuk bulan {{ NamaBulan::periode($bulan, $tahun) }}</strong>
                            @auth('admin')
                                Pilih unit pada filter di atas, atau tambahkan obat dari halaman Daftar Obat.
                            @else
                                Obat akan muncul di sini setelah terdaftar untuk unit ini.
                            @endauth
                        </div>
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

@include('obat.modal-penerimaan-obat')
