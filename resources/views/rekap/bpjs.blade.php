@extends('layouts.admin-lte.app')

@section('title', 'Rekapitulasi Iuran BPJS')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Rekapitulasi Iuran BPJS Kesehatan</h1>
            <p class="sk-sub">Catat iuran per kategori setiap bulan, lalu validasi bila sudah final.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    @include('rekap.partials.pilih-tahun', [
        'rute' => 'rekap.bpjs.index',
        'ajakan' => 'Silakan pilih tahun terlebih dahulu untuk melihat rekapitulasi iuran BPJS Kesehatan.',
    ])

    @if ($selectedTahun)
        <div class="card">
            <div class="card-header"><h2 class="sk-kartu-judul">Input Iuran {{ $selectedTahun }}</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('rekap.bpjs.store') }}" id="mainRekapForm">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $selectedTahun }}">

                    @include('rekap.partials.pilih-bulan', ['bulanTerpilih' => $selectedBulan])

                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                        @include('rekap.partials.isian-nominal', ['kolom' => 'total_iuran_bpjs', 'awalanId' => 'isian', 'nilai' => null])
                    </div>

                    <div class="sk-aksi-form sk-aksi-penuh">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            @include('rekap.partials.kepala-data', ['ruteExport' => 'rekap.bpjs.bpjs.export'])

            <div class="table-responsive sk-tabel sk-rekap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th rowspan="2" class="sk-beku">Bulan</th>
                            <th colspan="{{ $kategori->count() }}" class="sk-tengah">Jumlah Pembayaran</th>
                            <th rowspan="2" class="sk-sel-total">Jumlah Total</th>
                            <th rowspan="2" class="sk-tengah">Validasi</th>
                            <th rowspan="2">Aksi</th>
                        </tr>
                        <tr>
                            @foreach ($kategori as $k)
                                <th>{{ $k->nama }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($grouped as $row)
                            <tr>
                                <td class="sk-beku fw-semibold">{{ $row['bulan'] }} {{ $row['tahun'] }}</td>
                                @foreach ($kategori as $k)
                                    <td>{{ number_format($row['kategori'][$k->id] ?? 0, 0, ',', '.') }}</td>
                                @endforeach
                                <td class="sk-sel-total">{{ number_format($row['total'] ?? 0, 0, ',', '.') }}</td>
                                @include('rekap.partials.status-aksi', ['slug' => 'bpjs'])
                            </tr>
                        @empty
                            @include('rekap.partials.belum-ada-data', ['jumlahKolom' => $kategori->count() + 4])
                        @endforelse

                        <tr class="sk-baris-total">
                            <td class="sk-beku">Jumlah</td>
                            @foreach ($kategori as $k)
                                <td>{{ number_format($annualTotals[$k->id] ?? 0, 0, ',', '.') }}</td>
                            @endforeach
                            <td>{{ number_format($annualTotals['all_kategoris_total'] ?? 0, 0, ',', '.') }}</td>
                            <td></td>
                            <td></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Modal ubah dan validasi, di luar tabel; hanya untuk bulan yang belum divalidasi --}}
        @foreach ($grouped as $row)
            @if (empty($row['validasi']))
                <div class="modal fade" id="editModal{{ $row['bulan_id'] }}{{ $row['tahun'] }}" tabindex="-1" aria-labelledby="editModalLabel{{ $row['bulan_id'] }}{{ $row['tahun'] }}" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
                        <div class="modal-content">
                            <form method="POST" action="{{ route('rekap.bpjs.update', ['tahun' => $row['tahun'], 'bulan_id' => $row['bulan_id']]) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editModalLabel{{ $row['bulan_id'] }}{{ $row['tahun'] }}">Edit Data - {{ $row['bulan'] }} {{ $row['tahun'] }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row row-cols-1 row-cols-md-2 g-3">
                                        @include('rekap.partials.isian-nominal', ['kolom' => 'total_iuran_bpjs', 'awalanId' => "ubah{$row['bulan_id']}-", 'nilai' => $row['kategori']])
                                    </div>
                                </div>
                                <div class="modal-footer">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                    <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan Perubahan</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                @include('rekap.partials.modal-validasi', ['slug' => 'bpjs'])
            @endif
        @endforeach
    @endif
@endsection

@include('rekap.partials.skrip-rupiah')
