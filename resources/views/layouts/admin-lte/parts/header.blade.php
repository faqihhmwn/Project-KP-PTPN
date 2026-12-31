@php
    $admin = Auth::guard('admin')->user();
    $pengguna = $admin ?? Auth::guard('web')->user();
    $asal = $admin ? 'Admin Pusat' : ($pengguna?->unit->nama ?? '-');
@endphp

<nav class="app-header navbar navbar-expand" data-bs-theme="light">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup menu">
                    <i class="bi bi-list"></i>
                </a>
            </li>
        </ul>

        <div class="sk-navbar-judul text-truncate">@yield('title', config('app.name'))</div>

        <ul class="navbar-nav flex-shrink-0">
            <li class="nav-item d-none d-md-block">
                <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Layar penuh">
                    <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                    <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none"></i>
                </a>
            </li>

            @if ($pengguna)
                <li class="nav-item dropdown user-menu">
                    <a href="#" class="nav-link dropdown-toggle" role="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu profil">
                        <span class="sk-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($pengguna->name, 0, 1)) }}</span>
                        <span class="sk-profil-ringkas d-none d-md-block">
                            <span class="d-block fw-semibold text-truncate">{{ $pengguna->name }}</span>
                            <small class="d-block text-muted text-truncate">{{ $asal }}</small>
                        </span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <li class="user-header">
                            <span class="sk-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($pengguna->name, 0, 1)) }}</span>
                            <p>
                                {{ $pengguna->name }}
                                <small>{{ $asal }}</small>
                                <small>Bergabung sejak {{ $pengguna->created_at?->translatedFormat('F Y') ?? '-' }}</small>
                            </p>
                        </li>
                        <li class="user-footer">
                            {{-- Halaman profil hanya melayani akun unit; admin belum punya halaman ganti kata sandi --}}
                            @unless ($admin)
                                <a href="{{ route('profile.edit') }}" class="sk-menu-profil">
                                    <i class="bi bi-key"></i> Profil dan kata sandi
                                </a>
                            @endunless
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="sk-menu-profil">
                                    <i class="bi bi-box-arrow-right"></i> Keluar
                                </button>
                            </form>
                        </li>
                    </ul>
                </li>
            @endif
        </ul>
    </div>
</nav>
