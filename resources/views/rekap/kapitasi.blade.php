@extends('layouts.admin-lte.app')

@section('title', 'Rekapitulasi Dana Kapitasi')

@section('content')
    <div class="sk-kepala">
        <div>
            <h1 class="sk-judul">Rekapitulasi Biaya Pemakaian Dana Kapitasi</h1>
            <p class="sk-sub">Catat dana masuk dan pemakaiannya; sisa saldo dihitung otomatis per bulan.</p>
        </div>
    </div>

    @include('layouts.admin-lte.parts.pesan')

    @include('rekap.partials.pilih-tahun', [
        'rute' => 'rekap.kapitasi.index',
        'ajakan' => 'Silakan pilih tahun terlebih dahulu untuk melihat rekapitulasi biaya pemakaian dana kapitasi.',
    ])

    @if ($selectedTahun)
        <div class="row row-cols-1 row-cols-md-2 g-3 mb-3 sk-rata">
            <div class="col">
                <div class="card">
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="sk-kpi">
                            <span class="sk-kpi-ikon"><i class="bi bi-wallet2"></i></span>
                            <div>
                                <p class="sk-kpi-label">Sisa Saldo Awal Tahun</p>
                                <p class="sk-kpi-nilai">Rp {{ number_format($saldoAwalTahun ?? 0, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#editSaldoAwalModal">
                            <i class="bi bi-pencil-square"></i> Edit
                        </button>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card">
                    <div class="card-body d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="sk-kpi">
                            <span class="sk-kpi-ikon"><i class="bi bi-cash-coin"></i></span>
                            <div>
                                <p class="sk-kpi-label">Sisa Saldo Saat Ini</p>
                                <p @class(['sk-kpi-nilai', 'sk-minus' => ($saldoSaatIni ?? 0) < 0])>Rp {{ number_format($saldoSaatIni ?? 0, 0, ',', '.') }}</p>
                            </div>
                        </div>
                        <button type="button" class="btn btn-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#rincianSaldoModal">
                            Lihat Rincian
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><h2 class="sk-kartu-judul">Input Dana Kapitasi {{ $selectedTahun }}</h2></div>
            <div class="card-body">
                <form method="POST" action="{{ route('rekap.kapitasi.store') }}" id="mainRekapForm">
                    @csrf
                    <input type="hidden" name="tahun" value="{{ $selectedTahun }}">

                    @include('rekap.partials.pilih-bulan', ['bulanTerpilih' => $selectedBulan])

                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 mb-4">
                        <div class="col">
                            <label for="total_dana_masuk" class="form-label">Total Dana Masuk</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" name="total_dana_masuk" id="total_dana_masuk" class="form-control rupiah-input" required min="0"
                                    value="{{ old('total_dana_masuk') }}">
                            </div>
                        </div>
                    </div>

                    <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                        @include('rekap.partials.isian-nominal', ['kolom' => 'total_biaya_kapitasi', 'awalanId' => 'isian', 'nilai' => null])
                    </div>

                    <div class="sk-aksi-form sk-aksi-penuh">
                        <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="card">
            @include('rekap.partials.kepala-data', ['ruteExport' => 'rekap.kapitasi.kapitasi.export'])

            <div class="table-responsive sk-tabel sk-rekap">
                <table class="table table-hover">
                    <thead>
                        <tr>
                            <th rowspan="2" class="sk-beku">Bulan</th>
                            <th rowspan="2" class="sk-sel-masuk">Dana Masuk</th>
                            <th colspan="{{ $kategori->count() }}" class="sk-tengah">Pembayaran</th>
                            <th rowspan="2" class="sk-sel-total">Total Pembayaran</th>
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
                                <td class="sk-sel-masuk">{{ number_format($danaMasuk[$row['bulan_id']] ?? 0, 0, ',', '.') }}</td>
                                @foreach ($kategori as $k)
                                    <td>{{ number_format($row['kategori'][$k->id] ?? 0, 0, ',', '.') }}</td>
                                @endforeach
                                <td class="sk-sel-total">{{ number_format($row['total'] ?? 0, 0, ',', '.') }}</td>
                                @include('rekap.partials.status-aksi', ['slug' => 'kapitasi'])
                            </tr>
                        @empty
                            @include('rekap.partials.belum-ada-data', ['jumlahKolom' => $kategori->count() + 5])
                        @endforelse

                        <tr class="sk-baris-total">
                            <td class="sk-beku">TOTAL BIAYA</td>
                            <td>{{ number_format(array_sum($danaMasuk), 0, ',', '.') }}</td>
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
                            <form method="POST" action="{{ route('rekap.kapitasi.update', ['tahun' => $row['tahun'], 'bulan_id' => $row['bulan_id']]) }}">
                                @csrf
                                @method('PUT')
                                <div class="modal-header">
                                    <h5 class="modal-title" id="editModalLabel{{ $row['bulan_id'] }}{{ $row['tahun'] }}">Edit Data - {{ $row['bulan'] }} {{ $row['tahun'] }}</h5>
                                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                                </div>
                                <div class="modal-body">
                                    <div class="row row-cols-1 row-cols-md-2 g-3">
                                        <div class="col w-100">
                                            <label for="dana_masuk{{ $row['bulan_id'] }}" class="form-label">Total Dana Masuk</label>
                                            <div class="input-group">
                                                <span class="input-group-text">Rp</span>
                                                <input type="text" inputmode="numeric" name="total_dana_masuk" id="dana_masuk{{ $row['bulan_id'] }}" class="form-control rupiah-input" required min="0"
                                                    value="{{ number_format($danaMasuk[$row['bulan_id']] ?? 0, 0, ',', '.') }}">
                                            </div>
                                        </div>
                                        @include('rekap.partials.isian-nominal', ['kolom' => 'total_biaya_kapitasi', 'awalanId' => "ubah{$row['bulan_id']}-", 'nilai' => $row['kategori']])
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

                @include('rekap.partials.modal-validasi', ['slug' => 'kapitasi'])
            @endif
        @endforeach

        <div class="modal fade" id="editSaldoAwalModal" tabindex="-1" aria-labelledby="editSaldoAwalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('rekap.kapitasi.updateSaldoAwal', ['tahun' => $selectedTahun]) }}" id="formSaldoAwal">
                    @csrf
                    @method('PUT')
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title" id="editSaldoAwalLabel">Edit Sisa Saldo Awal Tahun {{ $selectedTahun }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <label for="saldo_awal_tahun" class="form-label">Saldo Awal Tahun</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="text" inputmode="numeric" class="form-control rupiah-input" name="saldo_awal_tahun" id="saldo_awal_tahun" min="0"
                                    value="{{ number_format($saldoAwalTahun ?? 0, 0, ',', '.') }}" required>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-primary"><i class="bi bi-save"></i> Simpan</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <div class="modal fade" id="rincianSaldoModal" tabindex="-1" aria-labelledby="rincianSaldoLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="rincianSaldoLabel">Rincian Sisa Saldo per Bulan - {{ $selectedTahun }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-0">
                        <table class="table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-3">Bulan</th>
                                    <th class="text-end pe-3">Sisa Saldo (Rp)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($sisaSaldoPerBulan as $item)
                                    <tr>
                                        <td class="ps-3">{{ $item['nama_bulan'] }}</td>
                                        <td @class(['text-end pe-3 fw-semibold', 'sk-minus' => $item['sisa_saldo'] < 0])>{{ number_format($item['sisa_saldo'], 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="2" class="sk-kosong">Belum ada data sisa saldo per bulan.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
@endsection

@include('rekap.partials.skrip-rupiah')
