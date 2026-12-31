{{--
    Bagian atas kartu data: judul, tombol export, dan banner bila periode yang disaring terkunci.
    Ikut dimuat ulang lewat AJAX, sehingga selalu sesuai filter terakhir.

    Variabel: $urlExport, $approvals (hanya milik unit sendiri untuk akun unit), $bulan, $tahun, $unitId, $adalahAdmin.
--}}
@php
    $periodeDipilih = $bulan && $tahun;
    $persetujuan = $periodeDipilih
        ? $approvals->where('bulan', $bulan)->where('tahun', $tahun)->when($adalahAdmin && $unitId, fn ($daftar) => $daftar->where('unit_id', $unitId))
        : collect();
@endphp

<div class="card-header">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <h2 class="sk-kartu-judul">Data Tersimpan{{ $periodeDipilih ? ' '.App\Support\NamaBulan::periode($bulan, $tahun) : '' }}</h2>
        @if ($persetujuan->isNotEmpty())
            <span class="sk-lencana sk-lencana-kunci"><i class="bi bi-lock-fill"></i> Terkunci</span>
        @elseif ($periodeDipilih)
            <span class="sk-lencana sk-lencana-ok"><i class="bi bi-unlock-fill"></i> Terbuka</span>
        @endif
    </div>
    <div class="sk-aksi sk-aksi-penuh">
        <a href="{{ $urlExport }}" class="btn btn-outline-success" target="_blank">
            <i class="bi bi-file-earmark-excel"></i> Export Excel
        </a>
    </div>
</div>

@if ($persetujuan->isNotEmpty())
    <div class="sk-banner sk-terkunci mx-3 mt-3 mb-3">
        <strong>Periode {{ App\Support\NamaBulan::periode($bulan, $tahun) }} terkunci.</strong>
        @if ($adalahAdmin && ! $unitId)
            Laporan {{ $persetujuan->count() }} unit pada periode ini sudah disetujui dan tidak dapat diubah.
        @else
            Laporannya sudah disetujui dan tidak dapat diubah.
        @endif
    </div>
@endif
