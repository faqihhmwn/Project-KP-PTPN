@extends('layouts.admin-lte.app')

@section('title', 'Rekapitulasi Biaya Kesehatan')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Rekapitulasi Biaya Kesehatan - PTPN I Regional 7</h1>
            <p class="sk-sub">Bandingkan biaya nyata setiap bulan dengan anggaran tahunannya.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    @include('rekap.partials.pilih-tahun', [
        'rute' => 'rekap.regional.index',
        'ajakan' => 'Silakan pilih Tahun terlebih dahulu untuk mengisi rekap biaya.',
    ])

    @if ($selectedTahun)
        <div class="card">
            <div class="card-header"><h2 class="sk-kartu-judul">Input Biaya {{ $selectedTahun }}</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('rekap.regional.store') }}" id="mainRekapForm">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $selectedTahun }}">

                    @include('rekap.partials.pilih-bulan')

                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                        @include('rekap.partials.isian-nominal', ['kolom' => 'total_biaya_kesehatan', 'awalanId' => 'isian', 'nilai' => null])
                    </div>

                    <div class="sk-aksi-form sk-aksi-penuh">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            @include('rekap.partials.kepala-data', ['ruteExport' => 'rekap.regional.biayakesehatan.export'])

            <div class="table-responsive sk-tabel sk-rekap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th rowspan="2" class="sk-beku">Rekap per Bulan</th>
                            <th colspan="{{ $kategori->count() }}" class="sk-tengah">Real Biaya</th>
                            <th rowspan="2" class="sk-sel-total">Total Biaya Kesehatan</th>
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
                                @include('rekap.partials.status-aksi', ['slug' => 'regional'])
                            </tr>
                        @empty
                            @include('rekap.partials.belum-ada-data', ['jumlahKolom' => $kategori->count() + 4])
                        @endforelse

                        <tr class="sk-baris-total">
                            <td class="sk-beku">TOTAL</td>
                            @foreach ($kategori as $k)
                                <td>{{ number_format($annualTotals[$k->id] ?? 0, 0, ',', '.') }}</td>
                            @endforeach
                            <td>{{ number_format($annualTotals['all_kategoris_total'] ?? 0, 0, ',', '.') }}</td>
                            <td></td>
                            <td></td>
                        </tr>

                        <tr class="sk-baris-anggaran">
                            <td class="sk-beku">JUMLAH ANGGARAN</td>
                            @foreach ($kategori as $k)
                                <td>{{ number_format($biayaTersedia[$k->id] ?? 0, 0, ',', '.') }}</td>
                            @endforeach
                            <td>{{ number_format($biayaTersedia['all_kategoris_total'] ?? 0, 0, ',', '.') }}</td>
                            <td></td>
                            <td>
                                <button type="button" class="btn btn-sm btn-secondary" data-bs-toggle="modal" data-bs-target="#editBiayaTersediaModal">
                                    <i class="bi bi-pencil-square"></i> Edit Anggaran
                                </button>
                            </td>
                        </tr>

                        {{-- Realisasi dibanding anggaran --}}
                        @php $persen = fn ($kunci) => ($biayaTersedia[$kunci] ?? 0) > 0 ? ($annualTotals[$kunci] ?? 0) / $biayaTersedia[$kunci] * 100 : 0; @endphp
                        <tr class="sk-baris-persen">
                            <td class="sk-beku">REKAP 1 TAHUN</td>
                            @foreach ([...$kategori->pluck('id'), 'all_kategoris_total'] as $kunci)
                                <td @class(['sk-minus' => $persen($kunci) > 100])>{{ number_format($persen($kunci), 2) }}%</td>
                            @endforeach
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
                            <form method="POST" action="{{ route('rekap.regional.update', ['tahun' => $row['tahun'], 'bulan_id' => $row['bulan_id']]) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editModalLabel{{ $row['bulan_id'] }}{{ $row['tahun'] }}">Edit Data - {{ $row['bulan'] }} {{ $row['tahun'] }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row row-cols-1 row-cols-md-2 g-3">
                                        @include('rekap.partials.isian-nominal', ['kolom' => 'total_biaya_kesehatan', 'awalanId' => "ubah{$row['bulan_id']}-", 'nilai' => $row['kategori']])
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

                @include('rekap.partials.modal-validasi', ['slug' => 'regional'])
            @endif
        @endforeach

        <div class="modal fade" id="editBiayaTersediaModal" tabindex="-1" aria-labelledby="editBiayaTersediaModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content">
                    <form method="POST" action="{{ route('rekap.regional.biayaTersedia.storeOrUpdate') }}">
                        @csrf
                        <input type="hidden" name="tahun" value="{{ $selectedTahun }}">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editBiayaTersediaModalLabel">Edit Jumlah Anggaran - Tahun {{ $selectedTahun }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <p>Masukkan nilai jumlah anggaran yang tersedia untuk masing-masing kategori di tahun {{ $selectedTahun }}.</p>
                            <div class="row row-cols-1 row-cols-md-2 g-3">
                                @include('rekap.partials.isian-nominal', ['kolom' => 'total_tersedia', 'awalanId' => 'anggaran', 'nilai' => $biayaTersedia])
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
    @endif
@endsection

@include('rekap.partials.skrip-rupiah')
