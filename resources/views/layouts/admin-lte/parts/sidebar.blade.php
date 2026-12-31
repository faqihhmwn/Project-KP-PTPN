@php
    $adalahAdmin = Auth::guard('admin')->check();
    $ruteObat = $adalahAdmin ? 'admin.obat.' : 'obat.';

    // Judul kelompok => [nama route, ikon, tulisan, pola route yang menandai menu ini aktif]
    $kelompokMenu = array_filter([
        'Rekapitulasi biaya' => $adalahAdmin ? [
            ['rekap.regional.index', 'bi-cash-stack', 'Biaya Kesehatan', ['rekap.regional.*']],
            ['rekap.bpjs.index', 'bi-shield-check', 'Iuran BPJS', ['rekap.bpjs.*']],
            ['rekap.kapitasi.index', 'bi-wallet2', 'Dana Kapitasi', ['rekap.kapitasi.*']],
        ] : [],
        'Farmasi' => [
            [$ruteObat.'dashboard', 'bi-capsule-pill', 'Ringkasan Farmasi', [$ruteObat.'dashboard']],
            [$ruteObat.'index', 'bi-list-ul', 'Daftar Obat', [$ruteObat.'index', $ruteObat.'show', $ruteObat.'edit', $ruteObat.'create', 'obat.show', 'obat.edit']],
            [$ruteObat.'rekapitulasi', 'bi-table', 'Rekapitulasi Harian', [$ruteObat.'rekapitulasi', 'obat.rekapitulasi.detail', 'admin.obat.rekapitulasi.detail']],
            [$ruteObat.'analisis.obat', 'bi-graph-up', 'Analisis Obat', [$ruteObat.'analisis.*']],
        ],
    ]);
@endphp

<aside class="app-sidebar sk-sidebar" data-bs-theme="dark">
    <div class="sidebar-brand">
        <a href="{{ route('dashboard') }}" class="brand-link">
            <span class="sk-logo"><img src="{{ asset('assets/img/sidebar/logo-ptpn.png') }}" alt="Logo Perkebunan Nusantara" width="57" height="28"></span>
            <span class="sk-merek">Simpelkes <small>PTPN I Regional 7</small></span>
        </a>
    </div>

    <div class="sidebar-wrapper">
        <nav aria-label="Menu utama">
            <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" data-accordion="false">
                <li class="nav-item">
                    <a href="{{ route('dashboard') }}" @class(['nav-link', 'active' => request()->routeIs('dashboard')])>
                        <i class="nav-icon bi bi-speedometer2"></i>
                        <p>Dashboard</p>
                    </a>
                </li>
                <li class="nav-item">
                    <a href="#" @class(['nav-link', 'active' => request()->routeIs('laporan.*')]) role="button"
                        data-bs-toggle="offcanvas" data-bs-target="#laporanSidebar" aria-controls="laporanSidebar">
                        <i class="nav-icon bi bi-journal-medical"></i>
                        <p>Laporan Kesehatan</p>
                    </a>
                </li>

                @foreach ($kelompokMenu as $judulKelompok => $menu)
                    <li class="nav-header">{{ $judulKelompok }}</li>
                    @foreach ($menu as [$rute, $ikon, $tulisan, $polaAktif])
                        <li class="nav-item">
                            <a href="{{ route($rute) }}" @class(['nav-link', 'active' => request()->routeIs($polaAktif)])>
                                <i class="nav-icon bi {{ $ikon }}"></i>
                                <p>{{ $tulisan }}</p>
                            </a>
                        </li>
                    @endforeach
                @endforeach
            </ul>
        </nav>
    </div>
</aside>

{{-- Daftar jenis laporan, dibuka dari menu Laporan Kesehatan --}}
<div class="offcanvas offcanvas-end sk-panel-laporan" tabindex="-1" id="laporanSidebar" aria-labelledby="laporanSidebarLabel">
    <div class="offcanvas-header">
        <div>
            <h5 class="offcanvas-title" id="laporanSidebarLabel">Laporan Kesehatan</h5>
            <small class="text-muted">Pilih jenis laporan</small>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Tutup"></button>
    </div>
    <div class="offcanvas-body p-2">
        <div class="list-group list-group-flush">
            @foreach (App\Enums\JenisLaporan::cases() as $jenisLaporan)
                @php $sedangDibuka = request()->routeIs("laporan.{$jenisLaporan->slug()}.*"); @endphp
                <a href="{{ $jenisLaporan->route('index') }}" @class(['list-group-item list-group-item-action', 'active' => $sedangDibuka]) @if ($sedangDibuka) aria-current="page" @endif>
                    <i class="bi bi-file-earmark-medical"></i> {{ $jenisLaporan->judul() }}
                </a>
            @endforeach
        </div>
    </div>
</div>
