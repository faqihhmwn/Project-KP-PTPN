{{--
    Kartu angka utama, rincian per kategori, dan grafik; dipakai dashboard unit dan admin.

    Hanya menampilkan ulang $ringkasan dari controller. $tautanDetail menampilkan tombol ke halaman laporannya.
--}}
@php
    $daftar = collect($ringkasan);
    $totalKategori = fn ($nama) => $daftar->firstWhere('nama', $nama)['total'] ?? null;
    $kartu = array_filter([
        ['bi-clipboard2-pulse', 'Kategori terisi', $daftar->where('total', '>', 0)->count().' dari '.$daftar->count()],
        ['bi-heart-pulse', 'Kasus penyakit', $totalKategori('PENYAKIT')],
        ['bi-hospital', 'Pasien opname', $totalKategori('OPNAME')],
        ['bi-cone-striped', 'Kecelakaan kerja', $totalKategori('KECELAKAAN KERJA')],
    ], fn ($isi) => $isi[2] !== null);
    $kategoriTampil = $daftar->map(fn ($kategori) => $kategori + [
        'cocok' => collect($kategori['subkategori'])->filter(fn ($sub) => request('search') === null || stripos($sub['nama'], request('search')) !== false),
    ])->filter(fn ($kategori) => $kategori['cocok']->isNotEmpty());
@endphp

<div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4 sk-rata">
    @foreach ($kartu as [$ikon, $label, $nilai])
        <div class="col">
            <div class="card">
                <div class="card-body sk-kpi">
                    <span class="sk-kpi-ikon"><i class="bi {{ $ikon }}"></i></span>
                    <div>
                        <p class="sk-kpi-label">{{ $label }}</p>
                        <p class="sk-kpi-nilai">{{ is_numeric($nilai) ? number_format($nilai, 0, ',', '.') : $nilai }}</p>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="card">
    <div class="card-header">
        <h2 class="sk-kartu-judul">Jumlah laporan per kategori</h2>
    </div>
    <div class="card-body">
        <div class="sk-grafik"><canvas id="kategoriChart" role="img" aria-label="Grafik batang jumlah laporan per kategori"></canvas></div>
    </div>
</div>

<div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3 sk-rata">
    @forelse ($kategoriTampil as $kategori)
        <div class="col">
            <div class="card">
                <div class="card-header">
                    <h2 class="sk-kartu-judul">{{ $kategori['nama'] }}</h2>
                    <span class="sk-lencana sk-angka">Total: {{ number_format($kategori['cocok']->sum('total'), 0, ',', '.') }}</span>
                </div>
                <div class="card-body d-flex flex-column">
                    <ul class="sk-rincian sk-angka">
                        @foreach ($kategori['cocok'] as $sub)
                            <li>
                                <span>{{ $sub['nama'] }}</span>
                                <span class="{{ $sub['total'] ? 'fw-semibold' : 'sk-nol' }}">{{ number_format($sub['total'], 0, ',', '.') }}</span>
                            </li>
                        @endforeach
                    </ul>
                    @if ($tautanDetail)
                        <div class="mt-auto pt-3">
                            <a href="{{ url('/laporan/'.Str::slug($kategori['nama'], '-')) }}" class="btn btn-sm btn-outline-primary">Lihat Detail</a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="col w-100">
            <div class="card">
                <div class="sk-kosong">
                    <i class="bi bi-search"></i>
                    <strong>Subkategori tidak ditemukan</strong>
                    Coba kata kunci lain atau kosongkan kolom pencarian.
                </div>
            </div>
        </div>
    @endforelse
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('kategoriChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: @json(array_column($ringkasan, 'nama')),
            datasets: [{
                label: 'Jumlah Laporan',
                data: @json(array_column($ringkasan, 'total')),
                backgroundColor: '#047857',
                hoverBackgroundColor: '#064e3b',
                borderRadius: 4,
                maxBarThickness: 40
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            locale: 'id-ID',
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                x: {
                    grid: { display: false }
                },
                y: {
                    beginAtZero: true,
                    grid: { color: '#e6ebe8' }
                }
            }
        }
    });
</script>
