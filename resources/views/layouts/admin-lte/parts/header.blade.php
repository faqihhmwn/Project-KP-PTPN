@php
    $admin = Auth::guard('admin')->user();
    $pengguna = $admin ?? Auth::guard('web')->user();
    $asal = $admin ? 'Admin Pusat' : ($pengguna?->unit->nama ?? '-');
@endphp

<nav class="app-header navbar navbar-expand bg-light shadow" data-bs-theme="light">
    <div class="container-fluid">
        <ul class="navbar-nav">
            <li class="nav-item">
                <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button" aria-label="Buka atau tutup menu">
                    <i class="bi bi-list"></i>
                </a>
            </li>
        </ul>

        <ul class="navbar-nav ms-auto">
            <li class="nav-item">
                <a class="nav-link" href="#" data-lte-toggle="fullscreen" aria-label="Layar penuh">
                    <i data-lte-icon="maximize" class="bi bi-arrows-fullscreen"></i>
                    <i data-lte-icon="minimize" class="bi bi-fullscreen-exit" style="display: none"></i>
                </a>
            </li>

            @if ($pengguna)
                <li class="nav-item dropdown user-menu">
                    <a href="#" class="nav-link dropdown-toggle" data-bs-toggle="dropdown" aria-label="Menu profil">
                        <i class="bi bi-person-circle d-md-none"></i>
                        <span class="d-none d-md-inline">{{ $pengguna->name }} - {{ $asal }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-lg dropdown-menu-end">
                        <li class="user-header text-bg-primary">
                            <img src="{{ asset('assets/img/user2-160x160.jpg') }}" class="rounded-circle shadow" alt="">
                            <p>
                                {{ $pengguna->name }} - {{ $asal }}
                                <small>Bergabung sejak {{ $pengguna->created_at?->translatedFormat('F Y') ?? '-' }}</small>
                            </p>
                        </li>
                        <li class="user-footer">
                            {{-- Halaman profil hanya melayani akun unit; admin belum punya halaman ganti kata sandi --}}
                            @unless ($admin)
                                <a href="{{ route('profile.edit') }}" class="btn btn-default btn-flat">Ganti Password</a>
                            @endunless
                            <form method="POST" action="{{ route('logout') }}" class="d-inline float-end">
                                @csrf
                                <button type="submit" class="btn btn-default btn-flat">Keluar</button>
                            </form>
                        </li>
                    </ul>
                </li>
            @endif
        </ul>
    </div>
</nav>
