{{-- Dipakai form isian dan tabel data agar judulnya selalu sama --}}
@if ($jenis === App\Enums\JenisLaporan::KlaimAsuransi)
    <th>Status Klaim</th>
    <th>Jumlah Kasus</th>
@else
    <th>Subkategori</th>
    <th>Jumlah</th>
@endif
