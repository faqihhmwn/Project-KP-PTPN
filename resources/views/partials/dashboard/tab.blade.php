<ul class="nav nav-tabs sk-tab" id="dashboardTab" role="tablist">
    <li class="nav-item" role="presentation">
        <a class="nav-link {{ $tab === 'laporan' ? 'active' : '' }}" href="{{ route('dashboard', ['tab' => 'laporan']) }}">Laporan</a>
    </li>
    <li class="nav-item" role="presentation">
        <a class="nav-link {{ $tab === 'obat' ? 'active' : '' }}" href="{{ route('dashboard', ['tab' => 'obat']) }}">Daftar Obat</a>
    </li>
</ul>
